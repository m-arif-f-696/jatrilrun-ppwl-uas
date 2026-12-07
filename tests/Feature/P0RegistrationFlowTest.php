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

    public function test_downgrade_refund_uses_refund_queue_without_cancelling_registration(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $runner = User::factory()->create(['role' => 'runner']);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $tenK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        $this->createApprovedPayment($registration, 150000);

        $changeRequestResponse = $this->actingAs($runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", [
                'to_category_id' => $fiveK->id,
                'reason' => 'Perubahan jadwal latihan',
            ]);

        $changeRequestResponse->assertCreated()
            ->assertJsonMissingPath('data.no_rekening');
        $changeRequest = CategoryChangeRequest::query()->firstOrFail();

        Storage::disk('public')->put('temp/change-refund.jpg', 'bukti');
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", [
                'status' => 'APPROVED',
                'amount' => 1,
                'proof_path' => 'temp/change-refund.jpg',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nominal refund downgrade dapat disesuaikan melalui refund request.');
        $this->assertSame($tenK->id, $registration->fresh()->category_id);
        $this->assertDatabaseMissing('refund_requests', [
            'category_change_request_id' => $changeRequest->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", ['status' => 'APPROVED'])
            ->assertOk();

        $refund = RefundRequest::query()
            ->where('category_change_request_id', $changeRequest->id)
            ->firstOrFail();
        $this->assertDatabaseHas('refund_requests', [
            'id' => $refund->id,
            'status' => 'PENDING',
            'refund_amount' => 50000,
            'provider' => null,
            'no_rekening' => null,
            'account_holder_name' => null,
        ]);
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'category_id' => $fiveK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        $this->assertDatabaseMissing('transactions', [
            'category_change_request_id' => $changeRequest->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/refund-requests?status=PENDING')
            ->assertOk()
            ->assertJsonPath('data.0.category_change_request_id', $changeRequest->id);

        $this->actingAs($runner, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}/account", [
                'provider' => 'BCA',
                'no_rekening' => '1234567890',
                'account_holder_name' => 'Budi',
            ])
            ->assertOk()
            ->assertJsonPath('data.account_holder_name', 'Budi');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", [
                'status' => 'APPROVED',
                'refund_amount' => 40000,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.refund_amount', '40000.00');

        Storage::disk('public')->put('temp/refund.jpg', 'bukti');
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", [
                'status' => 'REFUNDED',
                'proof_path' => 'temp/refund.jpg',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'REFUNDED');

        $this->assertDatabaseHas('transactions', [
            'refund_request_id' => $refund->id,
            'category_change_request_id' => $changeRequest->id,
            'transaction_type' => TransactionType::REFUND->value,
            'direction' => 'OUT',
            'payment_status' => 'APPROVED',
            'amount' => 40000,
        ]);
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'category_id' => $fiveK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
    }

    public function test_downgrade_request_does_not_require_refund_account_details(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $tenK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);

        $this->actingAs($runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", [
                'to_category_id' => $fiveK->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('category_change_requests', [
            'registration_id' => $registration->id,
            'type' => CategoryChangeType::DOWNGRADE->value,
        ]);
    }

    public function test_downgrade_is_not_approved_when_refund_exceeds_paid_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $runner = User::factory()->create(['role' => 'runner']);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $tenK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        $this->createApprovedPayment($registration, 25000);

        $this->actingAs($runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", [
                'to_category_id' => $fiveK->id,
            ])
            ->assertCreated();
        $changeRequest = CategoryChangeRequest::query()->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", ['status' => 'APPROVED'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nominal refund melebihi saldo pembayaran bersih peserta.');

        $this->assertDatabaseHas('category_change_requests', [
            'id' => $changeRequest->id,
            'status' => CategoryChangeStatus::PENDING->value,
        ]);
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'category_id' => $tenK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        $this->assertDatabaseMissing('refund_requests', [
            'category_change_request_id' => $changeRequest->id,
        ]);
    }

    public function test_zero_rupiah_refund_does_not_require_proof_or_bank_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $fiveK = $this->createCategory($event, 5, 100000);
        $registration = $this->createRegistration($event, $fiveK, RegistrationStatus::VERIFIED);
        $this->createApprovedPayment($registration, 100000);

        $refund = RefundRequest::query()->create([
            'registration_id' => $registration->id,
            'status' => 'PENDING',
            'refund_amount' => 50000,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", [
                'status' => 'APPROVED',
                'refund_amount' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.refund_amount', '0.00');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", [
                'status' => 'REFUNDED',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'REFUNDED');

        $this->assertDatabaseHas('transactions', [
            'refund_request_id' => $refund->id,
            'transaction_type' => TransactionType::REFUND->value,
            'direction' => 'OUT',
            'payment_status' => 'APPROVED',
            'amount' => 0,
            'proof_path' => null,
        ]);
    }

    public function test_downgrade_request_is_blocked_while_another_refund_is_active(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $tenK->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        RefundRequest::query()->create([
            'registration_id' => $registration->id,
            'status' => 'PENDING',
            'refund_amount' => 50000,
            'no_rekening' => '1234567890',
            'provider' => 'BCA',
            'account_holder_name' => 'Budi',
            'requested_at' => now(),
        ]);

        $this->actingAs($runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", [
                'to_category_id' => $fiveK->id,
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'Masih ada refund request aktif.');

        $this->assertDatabaseMissing('category_change_requests', [
            'registration_id' => $registration->id,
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

    public function test_refund_and_category_change_reject_requests_past_refund_terms_deadline(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $event->update(['refund_terms' => now()->subMinute()]);
        $fiveK = $this->createCategory($event, 5, 100000);
        $tenK = $this->createCategory($event, 10, 150000);
        $registration = $this->createRegistration($event, $fiveK, RegistrationStatus::VERIFIED);
        $this->createApprovedPayment($registration, 100000);

        $this->actingAs($registration->runner, 'sanctum')
            ->postJson('/api/refund-requests', [
                'registration_id' => $registration->id,
                'reason' => 'Terlambat mengajukan',
                'no_rekening' => '1234567890',
                'provider' => 'BCA',
                'account_holder_name' => 'Runner',
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Batas waktu pengajuan refund telah berakhir.');

        $this->actingAs($registration->runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", [
                'to_category_id' => $tenK->id,
                'reason' => 'Terlambat ganti kategori',
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Batas waktu pengajuan perubahan kategori telah berakhir.');

        $event->update(['refund_terms' => now()->addDay()]);

        $this->actingAs($registration->runner, 'sanctum')
            ->postJson("/api/registrations/{$registration->id}/change-requests", [
                'to_category_id' => $tenK->id,
                'reason' => 'Masih dalam batas waktu',
            ])
            ->assertCreated();

        $refundRegistration = $this->createRegistration($event, $fiveK, RegistrationStatus::VERIFIED);
        $this->createApprovedPayment($refundRegistration, 100000);

        $this->actingAs($refundRegistration->runner, 'sanctum')
            ->postJson('/api/refund-requests', [
                'registration_id' => $refundRegistration->id,
                'reason' => 'Masih dalam batas waktu',
                'no_rekening' => '1234567890',
                'provider' => 'BCA',
                'account_holder_name' => 'Runner',
            ])
            ->assertCreated();
    }
}
