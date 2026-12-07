<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Jobs\SendNotificationEmail;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\RefundRequest;
use App\Models\Registration;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ParticipantExportAndEventCancelRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_admin_exports_all_participants_with_filters_and_without_sensitive_data(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin(EventRole::View);
        $verified = $this->createRegistration($event, $category, 'Nadia Putri', RegistrationStatus::VERIFIED, '0102');
        $this->createRegistration($event, $category, 'Dimas Aji', RegistrationStatus::WAITING_PAYMENT);

        $response = $this->actingAs($admin, 'sanctum')->get("/api/events/{$event->id}/participants/export");

        $response->assertOk();
        $this->assertStringContainsString("participants-{$event->slug}.xlsx", $response->headers->get('content-disposition'));
        $rows = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, true, true, false);

        $this->assertSame(['bib', 'nama', 'email', 'no_hp', 'gender', 'tanggal_lahir', 'kategori', 'status', 'tanggal_daftar', 'check_in'], $rows[0]);
        $this->assertCount(3, $rows, 'Header + semua peserta (semua status)');
        $this->assertNotContains('id_card', $rows[0]);

        $filtered = $this->actingAs($admin, 'sanctum')
            ->get("/api/events/{$event->id}/participants/export?status=VERIFIED");
        $filteredRows = IOFactory::load($filtered->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, true, true, false);
        $this->assertCount(2, $filteredRows);
        $this->assertSame(['0102', 'Nadia Putri'], [$filteredRows[1][0], $filteredRows[1][1]]);
        $this->assertSame($verified->bib_number, $filteredRows[1][0]);
    }

    public function test_participant_export_is_limited_to_admins_of_the_event(): void
    {
        [, $event] = $this->createEventWithAdmin(EventRole::View);

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum')
            ->get("/api/events/{$event->id}/participants/export")
            ->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'runner']), 'sanctum')
            ->get("/api/events/{$event->id}/participants/export")
            ->assertForbidden();
    }

    public function test_runner_completes_account_for_event_cancellation_refund_and_admin_records_transfer(): void
    {
        Queue::fake();
        Storage::fake('public');
        Storage::fake('private');
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        [, $event, $category] = $this->createEventWithAdmin(EventRole::Leader);
        $registration = $this->createRegistration($event, $category, 'Budi', RegistrationStatus::VERIFIED, '0001');
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 100000,
            'payment_status' => PaymentStatus::APPROVED->value,
        ]);

        $this->actingAs($superadmin, 'sanctum')->patchJson("/api/events/{$event->id}/cancel")->assertOk();
        $this->assertDatabaseHas('notifications', [
            'user_id' => $registration->runner_id,
            'type' => NotificationType::EVENT_CANCELLED->value,
            'related_id' => $event->id,
        ]);
        Queue::assertPushed(SendNotificationEmail::class);
        $refund = RefundRequest::query()->firstOrFail();
        Storage::disk('public')->put('temp/proof.jpg', 'bukti');

        // Antrean admin menampilkan refund APPROVED, tetapi transfer belum bisa dicatat tanpa rekening.
        $this->actingAs($superadmin, 'sanctum')
            ->getJson('/api/refund-requests?status=PENDING,APPROVED')
            ->assertOk()
            ->assertJsonPath('data.0.is_event_cancellation', true);
        $this->actingAs($superadmin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", ['status' => 'REFUNDED', 'proof_path' => 'temp/proof.jpg'])
            ->assertStatus(422);

        $this->actingAs(User::factory()->create(['role' => 'runner']), 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}/account", ['no_rekening' => '1', 'provider' => 'BCA', 'account_holder_name' => 'X'])
            ->assertNotFound();
        $this->actingAs($registration->runner, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}/account", ['no_rekening' => '123456', 'provider' => 'BCA'])
            ->assertStatus(422);
        $this->actingAs($registration->runner, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}/account", ['no_rekening' => '123456', 'provider' => 'BCA', 'account_holder_name' => 'Budi'])
            ->assertOk()
            ->assertJsonPath('data.account_holder_name', 'Budi');

        $this->actingAs($superadmin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", ['status' => 'REFUNDED', 'proof_path' => 'temp/proof.jpg'])
            ->assertOk()
            ->assertJsonPath('data.status', 'REFUNDED');
        $this->assertDatabaseHas('transactions', ['refund_request_id' => $refund->id, 'direction' => 'OUT', 'amount' => 100000]);

        $this->actingAs($registration->runner, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}/account", ['no_rekening' => '9', 'provider' => 'BNI', 'account_holder_name' => 'Budi'])
            ->assertStatus(409);
    }

    /**
     * @return array{0: User, 1: Event, 2: Category}
     */
    private function createEventWithAdmin(EventRole $role): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Export Event',
            'slug' => 'export-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
        ]);
        EventAdmin::query()->create(['event_id' => $event->id, 'admin_id' => $admin->id, 'permission' => $role->value]);
        $type = CategoryType::query()->create(['name' => '10K', 'color' => '#FF0000', 'distance_km' => 10]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $type->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);

        return [$admin, $event, $category];
    }

    private function createRegistration(Event $event, Category $category, string $name, RegistrationStatus $status, ?string $bib = null): Registration
    {
        return Registration::query()->create([
            'runner_id' => User::factory()->create(['role' => 'runner', 'name' => $name])->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'bib_number' => $bib,
            'status' => $status->value,
            'slot_reserved_until' => now()->addDay(),
        ]);
    }
}
