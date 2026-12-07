<?php

namespace Tests\Feature;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\EventRole;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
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
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRequestListTest extends TestCase
{
    use RefreshDatabase;

    public function test_change_request_list_returns_flat_attributes_counts_and_filters(): void
    {
        [$admin, $event] = $this->createAdminWithEvent('Jakarta City Run');
        $runner = User::factory()->create(['role' => 'runner', 'name' => 'Gabriella Samiah']);
        $category5k = $this->createCategory($event, '5K', 5, 100000);
        $category10k = $this->createCategory($event, '10K', 10, 150000);

        $upgrade = $this->createChangeRequest($event, $runner, $category5k, $category10k, CategoryChangeType::UPGRADE, CategoryChangeStatus::PENDING, 50000);
        $this->createChangeRequest($event, $runner, $category10k, $category5k, CategoryChangeType::DOWNGRADE, CategoryChangeStatus::PENDING, -50000);
        $this->createChangeRequest($event, $runner, $category5k, $category10k, CategoryChangeType::UPGRADE, CategoryChangeStatus::APPROVED, 50000);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/change-requests?status=PENDING&type=UPGRADE&search=Gabriella');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upgrade->id)
            ->assertJsonPath('data.0.runner_name', 'Gabriella Samiah')
            ->assertJsonPath('data.0.event_name', 'Jakarta City Run')
            ->assertJsonPath('data.0.event_id', $event->id)
            ->assertJsonPath('data.0.from_category_name', '5K')
            ->assertJsonPath('data.0.to_category_name', '10K')
            ->assertJsonPath('data.0.from_category_price', '100000.00')
            ->assertJsonPath('data.0.to_category_price', '150000.00')
            ->assertJsonPath('data.0.price_difference', '50000.00')
            // Counts mengikuti filter type/search tetapi tidak status.
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('counts.approved', 1)
            ->assertJsonPath('counts.rejected', 0);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/change-requests?search=tidak-ada')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_change_request_list_rejects_invalid_filters(): void
    {
        [$admin] = $this->createAdminWithEvent('Filter Event');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/change-requests?type=SIDEWAYS')
            ->assertStatus(422);
    }

    public function test_runner_change_request_list_only_returns_own_requests(): void
    {
        [, $event] = $this->createAdminWithEvent('Runner Change Requests');
        $runner = User::factory()->create(['role' => 'runner']);
        $otherRunner = User::factory()->create(['role' => 'runner']);
        $from = $this->createCategory($event, '10K', 10, 150000);
        $to = $this->createCategory($event, '5K', 5, 100000);
        $own = $this->createChangeRequest($event, $runner, $from, $to, CategoryChangeType::DOWNGRADE, CategoryChangeStatus::PENDING, -50000);
        $own->registration->update(['runner_id' => $runner->id]);
        $other = $this->createChangeRequest($event, $otherRunner, $from, $to, CategoryChangeType::DOWNGRADE, CategoryChangeStatus::PENDING, -50000);

        $this->actingAs($runner, 'sanctum')
            ->getJson('/api/change-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('data.0.runner_name', $runner->name)
            ->assertJsonPath('counts.pending', 1);

        $this->assertNotSame($own->id, $other->id);
    }

    public function test_runner_can_open_category_change_index_and_create_pages(): void
    {
        $runner = User::factory()->create([
            'role' => 'runner',
            'profile_status' => true,
        ]);

        $this->actingAs($runner)
            ->get(route('runner.change-category'))
            ->assertOk()
            ->assertSee('Change Category')
            ->assertSee(route('runner.change-category.create'));

        $this->get(route('runner.change-category.create'))
            ->assertOk()
            ->assertSee('Ajukan perubahan kategori');
    }

    public function test_refund_list_returns_flat_attributes_counts_and_filters(): void
    {
        [$admin, $event] = $this->createAdminWithEvent('Merapi Run');
        $runner = User::factory()->create(['role' => 'runner', 'name' => 'Nadia Putri']);
        $category = $this->createCategory($event, '50K', 50, 750000);

        $pending = $this->createRefund($event, $runner, $category, RefundStatus::PENDING);
        $this->createRefund($event, $runner, $category, RefundStatus::REJECTED);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/refund-requests?status=PENDING&search=Merapi');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.runner_name', 'Nadia Putri')
            ->assertJsonPath('data.0.event_name', 'Merapi Run')
            ->assertJsonPath('data.0.category_name', '50K')
            ->assertJsonPath('data.0.refund_amount', '600000.00')
            ->assertJsonPath('data.0.paid_amount', 750000)
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('counts.rejected', 1)
            ->assertJsonPath('counts.approved', 0)
            ->assertJsonPath('counts.refunded', 0);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/refund-requests?status=NOPE')
            ->assertStatus(422);
    }

    public function test_runner_refund_list_only_returns_own_refunds(): void
    {
        [, $event] = $this->createAdminWithEvent('Own Refund Run');
        $runner = User::factory()->create(['role' => 'runner']);
        $otherRunner = User::factory()->create(['role' => 'runner']);
        $category = $this->createCategory($event, '10K', 10, 150000);

        $own = $this->createRefund($event, $runner, $category, RefundStatus::PENDING);
        // Helper membuat runner baru per registrasi; pindahkan registrasi ini ke $runner.
        $own->registration->update(['runner_id' => $runner->id]);
        $this->createRefund($event, $otherRunner, $category, RefundStatus::PENDING);

        $this->actingAs($runner, 'sanctum')
            ->getJson('/api/refund-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('counts.pending', 1);
    }

    public function test_admin_can_approve_refund_with_adjusted_amount(): void
    {
        [$admin, $event] = $this->createAdminWithEvent('Adjust Refund Run');
        $runner = User::factory()->create(['role' => 'runner']);
        $category = $this->createCategory($event, '21K', 21, 750000);
        $refund = $this->createRefund($event, $runner, $category, RefundStatus::PENDING);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", [
                'status' => RefundStatus::APPROVED->value,
                'refund_amount' => 500000,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.refund_amount', '500000.00');

        $this->assertDatabaseHas('refund_requests', [
            'id' => $refund->id,
            'status' => RefundStatus::APPROVED->value,
            'refund_amount' => 500000,
        ]);
    }

    public function test_approving_refund_without_amount_keeps_policy_amount(): void
    {
        [$admin, $event] = $this->createAdminWithEvent('Default Refund Run');
        $runner = User::factory()->create(['role' => 'runner']);
        $category = $this->createCategory($event, '10K', 10, 750000);
        $refund = $this->createRefund($event, $runner, $category, RefundStatus::PENDING);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", ['status' => RefundStatus::APPROVED->value])
            ->assertOk()
            ->assertJsonPath('data.refund_amount', '600000.00');
    }

    public function test_refund_amount_cannot_exceed_total_payment(): void
    {
        [$admin, $event] = $this->createAdminWithEvent('Too Much Refund Run');
        $runner = User::factory()->create(['role' => 'runner']);
        $category = $this->createCategory($event, '5K', 5, 750000);
        $refund = $this->createRefund($event, $runner, $category, RefundStatus::PENDING);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/refund-requests/{$refund->id}", [
                'status' => RefundStatus::APPROVED->value,
                'refund_amount' => 900000,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('refund_requests', [
            'id' => $refund->id,
            'status' => RefundStatus::PENDING->value,
            'refund_amount' => 600000,
        ]);
    }

    /**
     * @return array{0: User, 1: Event}
     */
    private function createAdminWithEvent(string $eventName): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => $eventName,
            'slug' => str($eventName)->slug().'-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
            'refund_percentage' => 80,
        ]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        return [$admin, $event];
    }

    private function createCategory(Event $event, string $name, int $distance, int $price): Category
    {
        $categoryType = CategoryType::query()->create([
            'name' => $name,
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

    private function createRegistration(Event $event, User $runner, Category $category): Registration
    {
        // Satu runner hanya boleh punya satu registrasi per event, jadi tiap registrasi memakai runner baru bernama sama.
        $registrationRunner = User::factory()->create(['role' => 'runner', 'name' => $runner->name]);

        return Registration::query()->create([
            'runner_id' => $registrationRunner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
    }

    private function createChangeRequest(
        Event $event,
        User $runner,
        Category $from,
        Category $to,
        CategoryChangeType $type,
        CategoryChangeStatus $status,
        int $priceDifference,
    ): CategoryChangeRequest {
        return CategoryChangeRequest::query()->create([
            'registration_id' => $this->createRegistration($event, $runner, $from)->id,
            'type' => $type->value,
            'from_category_id' => $from->id,
            'to_category_id' => $to->id,
            'status' => $status->value,
            'price_difference' => $priceDifference,
        ]);
    }

    private function createRefund(Event $event, User $runner, Category $category, RefundStatus $status): RefundRequest
    {
        $registration = $this->createRegistration($event, $runner, $category);

        // Pembayaran peserta yang sudah disetujui (dasar nominal refund).
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 750000,
            'payment_status' => PaymentStatus::APPROVED->value,
        ]);

        return RefundRequest::query()->create([
            'registration_id' => $registration->id,
            'reason' => 'Tidak dapat mengikuti event',
            'refund_terms' => 'H-14',
            'refund_percentage' => 80,
            'refund_amount' => 600000,
            'no_rekening' => '1234567890',
            'provider' => 'BCA',
            'requested_at' => now(),
            'status' => $status->value,
        ]);
    }
}
