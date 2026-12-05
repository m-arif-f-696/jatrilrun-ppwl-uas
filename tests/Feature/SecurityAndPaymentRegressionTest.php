<?php

namespace Tests\Feature;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\EventRole;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryChangeRequest;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\RefundRequest;
use App\Models\Registration;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityAndPaymentRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_modify_other_event_by_spoofing_event_id_parameter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ownEvent = $this->createEvent($admin, EventRole::Edit);
        $victimEvent = $this->createEvent();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$victimEvent->id}?event_id={$ownEvent->id}", ['name' => 'Hacked'])
            ->assertForbidden();

        $this->assertNotSame('Hacked', $victimEvent->fresh()->name);
    }

    public function test_admin_cannot_modify_other_event_category_by_spoofing_event_id_with_own_category_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ownEvent = $this->createEvent($admin, EventRole::Edit);
        $victimEvent = $this->createEvent();
        $ownCategory = $this->createCategory($ownEvent, '5K', 5, 100000);
        $victimCategory = $this->createCategory($victimEvent, '10K', 10, 150000);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/categories/{$victimCategory->id}", ['event_id' => $ownCategory->id])
            ->assertForbidden();

        $this->assertNotNull(Category::query()->find($victimCategory->id));
    }

    public function test_admin_can_still_manage_own_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Renamed Event'])
            ->assertOk();
    }

    public function test_approved_upgrade_gets_fresh_reservation_and_is_not_expired_by_scheduler(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $from = $this->createCategory($event, '5K', 5, 100000);
        $to = $this->createCategory($event, '10K', 10, 150000);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $from->id,
            'status' => RegistrationStatus::VERIFIED->value,
            'slot_reserved_until' => now()->subDays(3),
        ]);
        $changeRequest = CategoryChangeRequest::query()->create([
            'registration_id' => $registration->id,
            'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $from->id,
            'to_category_id' => $to->id,
            'status' => CategoryChangeStatus::PENDING->value,
            'price_difference' => 50000,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", [
                'status' => CategoryChangeStatus::APPROVED->value,
            ])
            ->assertOk();

        $this->assertTrue($registration->fresh()->slot_reserved_until->isFuture());

        Artisan::call('app:expire-transactions');

        $this->assertSame(RegistrationStatus::WAITING_PAYMENT, $registration->fresh()->status);
    }

    public function test_submitted_payment_is_not_expired_and_can_still_be_approved_after_deadline(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, EventRole::Edit);
        $category = $this->createCategory($event, '5K', 5, 100000);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => RegistrationStatus::WAITING_CONFIRMATION->value,
            'slot_reserved_until' => now()->subHours(1),
        ]);
        $transaction = Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => 'REGISTRATION',
            'direction' => 'IN',
            'amount' => 100000,
            'payment_status' => 'PENDING',
            'expired' => now()->subHours(1),
        ]);

        Artisan::call('app:expire-transactions');

        $this->assertSame(RegistrationStatus::WAITING_CONFIRMATION, $registration->fresh()->status);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/transactions/{$transaction->id}/approve")
            ->assertOk();

        $this->assertSame(RegistrationStatus::VERIFIED, $registration->fresh()->status);
    }

    public function test_runner_can_view_refund_request_detail(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event, '5K', 5, 100000);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        $refund = RefundRequest::query()->create([
            'registration_id' => $registration->id,
            'reason' => 'Sakit',
            'refund_percentage' => 50,
            'refund_amount' => 50000,
            'no_rekening' => '123456',
            'provider' => 'BCA',
            'requested_at' => now(),
            'status' => 'APPROVED',
        ]);

        $this->actingAs($runner, 'sanctum')
            ->getJson("/api/refund-requests/{$refund->id}")
            ->assertOk();
    }

    public function test_signup_cannot_choose_role_and_always_creates_runner(): void
    {
        $this->postJson('/api/auth/signup', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'sneaky@example.com', 'role' => 'runner']);
    }

    public function test_email_verification_requires_signed_url(): void
    {
        $user = User::factory()->create(['role' => 'runner', 'email_verified_at' => null]);
        $hash = sha1($user->getEmailForVerification());

        $this->get("/email/verify/{$user->id}/{$hash}")->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);

        $signedUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => $hash,
        ]);

        $this->assertStringNotContainsString('/api/', $signedUrl);

        $this->get($signedUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('verification_modal.title', 'Email berhasil diverifikasi');
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email berhasil diverifikasi');

        // Klik tautan verifikasi kedua kalinya tetap tampil sebagai pesan modal (bukan 500).
        $this->get($signedUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('verification_modal.variant', 'danger');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email sudah terverifikasi sebelumnya.');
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

    private function createCategory(Event $event, string $name, int $distance, int $price): Category
    {
        $categoryType = CategoryType::query()->create([
            'name' => $name.uniqid(),
            'color' => '#FF0000',
            'distance_km' => $distance,
        ]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => $price,
            'max_participant' => 100,
        ]);
    }
}
