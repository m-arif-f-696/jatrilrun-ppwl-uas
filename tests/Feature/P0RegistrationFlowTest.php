<?php

namespace Tests\Feature;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\EventRole;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\CategoryChangeRequest;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\RefundRequest;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Registration\CategoryQuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class P0RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_category_registration_is_verified_with_bib_and_ticket(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event, 5, 0);

        $response = $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id]);

        $response->assertCreated()->assertJsonPath('data.status', 'VERIFIED');
        $registration = Registration::query()->firstOrFail();
        $this->assertNotNull($registration->bib_number);
        $this->assertNotNull($registration->ticket);
        $this->assertDatabaseHas('transactions', [
            'registration_id' => $registration->id,
            'payment_status' => PaymentStatus::APPROVED->value,
            'amount' => 0,
        ]);

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertStatus(400);
    }

    public function test_free_category_registration_respects_quota(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event, 5, 0, maxParticipant: 1);
        $this->createRegistration($event, $category, RegistrationStatus::VERIFIED);

        $this->actingAs(User::factory()->create(['role' => 'runner']), 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertStatus(400);

        $this->assertSame(1, Registration::query()->count());
    }

    public function test_runner_can_cancel_unpaid_registration_and_slot_is_released(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event, 5, 100000, maxParticipant: 1);
        $runner = User::factory()->create(['role' => 'runner']);

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertCreated();
        $registration = Registration::query()->firstOrFail();
        $this->assertSame(1, app(CategoryQuotaService::class)->usedQuota($category->id));

        $this->actingAs($runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertSame(0, app(CategoryQuotaService::class)->usedQuota($category->id));
        $this->assertDatabaseMissing('transactions', [
            'registration_id' => $registration->id,
            'payment_status' => PaymentStatus::PENDING->value,
        ]);
    }

    public function test_runner_cannot_cancel_registration_after_uploading_proof_or_for_other_runner(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event, 5, 100000);
        $registration = $this->createRegistration($event, $category, RegistrationStatus::WAITING_PAYMENT);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 100000,
            'payment_status' => PaymentStatus::PENDING->value,
            'proof_path' => 'payment-proofs/proof.jpg',
        ]);

        $this->actingAs($registration->runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/cancel")
            ->assertStatus(409);
        $this->actingAs(User::factory()->create(['role' => 'runner']), 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/cancel")
            ->assertNotFound();
    }

    public function test_registration_detail_includes_latest_registration_transaction_with_notes(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event, 5, 100000);
        $registration = $this->createRegistration($event, $category, RegistrationStatus::REJECTED);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 100000,
            'payment_status' => PaymentStatus::REJECTED->value,
            'notes' => 'Bukti tidak jelas',
        ]);

        $this->actingAs($registration->runner, 'sanctum')
            ->getJson("/api/registrations/{$registration->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'REJECTED')
            ->assertJsonPath('data.transaction.payment_status', 'REJECTED')
            ->assertJsonPath('data.transaction.notes', 'Bukti tidak jelas');
    }

    public function test_quota_counts_target_reservations_and_upgrade_origin_hold(): void
    {
        $event = $this->createEvent();
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $pending = $this->createRegistration($event, $fiveK, RegistrationStatus::VERIFIED);
        CategoryChangeRequest::query()->create([
            'registration_id' => $pending->id,
            'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $fiveK->id,
            'to_category_id' => $tenK->id,
            'status' => CategoryChangeStatus::PENDING->value,
            'price_difference' => 50000,
            'target_slot_reserved_until' => now()->addHours(24),
        ]);
        $quota = app(CategoryQuotaService::class);

        // Registrasi asal (5K) + reservasi tujuan pada request aktif (10K).
        $this->assertSame(1, $quota->usedQuota($fiveK->id));
        $this->assertSame(1, $quota->usedQuota($tenK->id));

        $upgrading = $this->createRegistration($event, $tenK, RegistrationStatus::WAITING_PAYMENT, now()->addHours(24));
        $approved = CategoryChangeRequest::query()->create([
            'registration_id' => $upgrading->id,
            'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $fiveK->id,
            'to_category_id' => $tenK->id,
            'status' => CategoryChangeStatus::APPROVED->value,
            'price_difference' => 50000,
        ]);
        Transaction::query()->create([
            'registration_id' => $upgrading->id,
            'category_change_request_id' => $approved->id,
            'transaction_type' => TransactionType::CATEGORY_CHANGE->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 50000,
            'payment_status' => PaymentStatus::PENDING->value,
        ]);

        // Slot asal 5K tetap ditahan selama upgrade menunggu pembayaran.
        $this->assertSame(2, $quota->usedQuota($fiveK->id));
        $this->assertSame(2, $quota->usedQuota($tenK->id));
    }

    public function test_rejected_upgrade_payment_restores_origin_category_and_verified_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = $this->createRegistration($event, $fiveK, RegistrationStatus::VERIFIED);
        $ticket = Ticket::query()->create(['registration_id' => $registration->id, 'token' => 'token-123']);
        $changeRequest = CategoryChangeRequest::query()->create([
            'registration_id' => $registration->id,
            'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $fiveK->id,
            'to_category_id' => $tenK->id,
            'status' => CategoryChangeStatus::PENDING->value,
            'price_difference' => 50000,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", ['status' => 'APPROVED'])
            ->assertOk();
        $transaction = Transaction::query()->where('category_change_request_id', $changeRequest->id)->firstOrFail();
        $transaction->update(['proof_path' => 'payment-proofs/x.jpg']);
        $registration->refresh()->update(['status' => RegistrationStatus::WAITING_CONFIRMATION->value]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/transactions/{$transaction->id}/reject", ['notes' => 'Tidak sesuai'])
            ->assertOk();

        $registration->refresh();
        $this->assertSame(RegistrationStatus::VERIFIED, $registration->status);
        $this->assertSame($fiveK->id, $registration->category_id);
        $this->assertNotNull($ticket->fresh());
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'payment_status' => 'REJECTED']);
    }

    public function test_expired_upgrade_payment_restores_origin_category(): void
    {
        $event = $this->createEvent();
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = $this->createRegistration($event, $tenK, RegistrationStatus::WAITING_PAYMENT, now()->subMinute());
        $changeRequest = CategoryChangeRequest::query()->create([
            'registration_id' => $registration->id,
            'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $fiveK->id,
            'to_category_id' => $tenK->id,
            'status' => CategoryChangeStatus::APPROVED->value,
            'price_difference' => 50000,
        ]);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'category_change_request_id' => $changeRequest->id,
            'transaction_type' => TransactionType::CATEGORY_CHANGE->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 50000,
            'payment_status' => PaymentStatus::PENDING->value,
            'expired' => now()->subMinute(),
        ]);

        $this->artisan('app:expire-transactions')->assertSuccessful();

        $registration->refresh();
        $this->assertSame(RegistrationStatus::VERIFIED, $registration->status);
        $this->assertSame($fiveK->id, $registration->category_id);
    }

    public function test_downgrade_approval_requires_refund_proof_and_records_out_transaction(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = $this->createRegistration($event, $tenK, RegistrationStatus::VERIFIED);
        $changeRequest = CategoryChangeRequest::query()->create([
            'registration_id' => $registration->id,
            'type' => CategoryChangeType::DOWNGRADE->value,
            'from_category_id' => $tenK->id,
            'to_category_id' => $fiveK->id,
            'status' => CategoryChangeStatus::PENDING->value,
            'price_difference' => -50000,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", ['status' => 'APPROVED'])
            ->assertStatus(422);
        $this->assertSame($tenK->id, $registration->fresh()->category_id);

        Storage::disk('public')->put('temp/refund.jpg', 'bukti');
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", [
                'status' => 'APPROVED',
                'proof_path' => 'temp/refund.jpg',
            ])
            ->assertOk();

        $this->assertSame($fiveK->id, $registration->fresh()->category_id);
        $this->assertDatabaseHas('transactions', [
            'category_change_request_id' => $changeRequest->id,
            'direction' => 'OUT',
            'payment_status' => 'APPROVED',
        ]);
    }

    public function test_category_change_is_rejected_after_event_start_or_check_in(): void
    {
        $event = $this->createEvent();
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = $this->createRegistration($event, $fiveK, RegistrationStatus::VERIFIED);
        $ticket = Ticket::query()->create(['registration_id' => $registration->id, 'token' => 'token-1']);

        $ticket->update(['checked_in' => now()]);
        $this->actingAs($registration->runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", ['to_category_id' => $tenK->id])
            ->assertStatus(409);

        $ticket->update(['checked_in' => null]);
        $event->update(['start_date' => now()->subHour(), 'end_date' => now()->addDay()]);
        $this->actingAs($registration->runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", ['to_category_id' => $tenK->id])
            ->assertStatus(409);
    }

    public function test_voluntary_refund_requires_account_holder_and_valid_timing(): void
    {
        $event = $this->createEvent();
        $event->update(['refund_percentage' => 50]);
        $category = $this->createCategory($event, 5, 100000);
        $registration = $this->createRegistration($event, $category, RegistrationStatus::VERIFIED);
        $this->createApprovedPayment($registration, 100000);
        $payload = [
            'registration_id' => $registration->id,
            'no_rekening' => '123456',
            'provider' => 'BCA',
        ];

        $this->actingAs($registration->runner, 'sanctum')
            ->postJson('/api/refund-requests', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('account_holder_name');

        $this->actingAs($registration->runner, 'sanctum')
            ->postJson('/api/refund-requests', $payload + ['account_holder_name' => 'Budi'])
            ->assertCreated()
            ->assertJsonPath('data.account_holder_name', 'Budi');
        $this->assertEquals(50000, RefundRequest::query()->firstOrFail()->refund_amount);

        $event->update(['start_date' => now()->subHour(), 'end_date' => now()->addDay()]);
        RefundRequest::query()->delete();
        $this->actingAs($registration->runner, 'sanctum')
            ->postJson('/api/refund-requests', $payload + ['account_holder_name' => 'Budi'])
            ->assertStatus(409);
    }

    public function test_cancelled_event_blocks_check_in_and_creates_full_refunds_without_duplicates(): void
    {
        $leader = User::factory()->create(['role' => 'superadmin']);
        $event = $this->createEvent();
        $event->update(['refund_percentage' => 20]);
        $category = $this->createCategory($event, 5, 100000);

        $paid = $this->createRegistration($event, $category, RegistrationStatus::VERIFIED);
        $this->createApprovedPayment($paid, 100000);
        $ticket = Ticket::query()->create(['registration_id' => $paid->id, 'token' => 'token-paid']);
        $withActiveRefund = $this->createRegistration($event, $category, RegistrationStatus::VERIFIED);
        $this->createApprovedPayment($withActiveRefund, 100000);
        RefundRequest::query()->create([
            'registration_id' => $withActiveRefund->id,
            'status' => 'PENDING',
            'refund_percentage' => 20,
            'refund_amount' => 20000,
            'no_rekening' => '1',
            'provider' => 'BCA',
            'requested_at' => now(),
        ]);
        $free = $this->createRegistration($event, $category, RegistrationStatus::VERIFIED);

        $this->actingAs($leader, 'sanctum')
            ->patchJson("/api/events/{$event->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(2, RefundRequest::query()->count());
        $this->assertEquals(100000, RefundRequest::query()->where('registration_id', $paid->id)->value('refund_amount'));
        $this->assertEquals(100000, RefundRequest::query()->where('registration_id', $withActiveRefund->id)->value('refund_amount'));
        $this->assertDatabaseMissing('refund_requests', ['registration_id' => $free->id]);

        $this->actingAs($leader, 'sanctum')
            ->patchJson("/api/events/{$event->id}/cancel")
            ->assertStatus(400);
        $this->assertSame(2, RefundRequest::query()->count());

        $this->actingAs($leader, 'sanctum')
            ->postJson("/api/registrations/{$paid->id}/check-in", ['token' => 'token-paid'])
            ->assertStatus(409);
        $this->assertNull($ticket->fresh()->checked_in);
        $this->assertNull($ticket->fresh()->checked_by);
    }

    private function createEvent(?User $admin = null, ?EventRole $role = null): Event
    {
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Event '.uniqid(),
            'slug' => 'event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(5),
            'status' => 'published',
        ]);

        if ($admin && $role) {
            EventAdmin::query()->create([
                'event_id' => $event->id,
                'admin_id' => $admin->id,
                'permission' => $role->value,
            ]);
        }

        return $event;
    }

    private function createCategory(Event $event, int $distance, int $price, int $maxParticipant = 100): Category
    {
        $categoryType = CategoryType::query()->create([
            'name' => $distance.'K '.uniqid(),
            'color' => '#FF0000',
            'distance_km' => $distance,
        ]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => $price,
            'max_participant' => $maxParticipant,
        ]);
    }

    private function createRegistration(
        Event $event,
        Category $category,
        RegistrationStatus $status,
        mixed $slotReservedUntil = null
    ): Registration {
        return Registration::query()->create([
            'runner_id' => User::factory()->create(['role' => 'runner'])->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => $status->value,
            'slot_reserved_until' => $slotReservedUntil ?? ($status === RegistrationStatus::WAITING_PAYMENT ? now()->addDay() : null),
        ]);
    }

    private function createApprovedPayment(Registration $registration, int $amount): Transaction
    {
        return Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => $amount,
            'payment_status' => PaymentStatus::APPROVED->value,
        ]);
    }
}
