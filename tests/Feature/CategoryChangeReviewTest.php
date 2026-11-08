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
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryChangeReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_override_category_change_amount_when_approving(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Category Change Event',
            'slug' => 'category-change-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
        ]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $fromCategory = $this->createCategory($event, '5K', 5, 100000);
        $toCategory = $this->createCategory($event, '10K', 10, 150000);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $fromCategory->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        $changeRequest = CategoryChangeRequest::query()->create([
            'registration_id' => $registration->id,
            'type' => CategoryChangeType::UPGRADE->value,
            'from_category_id' => $fromCategory->id,
            'to_category_id' => $toCategory->id,
            'status' => CategoryChangeStatus::PENDING->value,
            'price_difference' => 50000,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/change-requests/{$changeRequest->id}", [
                'status' => CategoryChangeStatus::APPROVED->value,
                'amount' => 25000,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.price_difference', '25000.00');
        $this->assertDatabaseHas('category_change_requests', [
            'id' => $changeRequest->id,
            'price_difference' => 25000,
            'status' => CategoryChangeStatus::APPROVED->value,
        ]);
        $this->assertDatabaseHas('transactions', [
            'registration_id' => $registration->id,
            'category_change_request_id' => $changeRequest->id,
            'transaction_type' => 'CATEGORY_CHANGE',
            'direction' => 'IN',
            'amount' => 25000,
            'payment_status' => 'PENDING',
        ]);
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::WAITING_PAYMENT->value,
            'category_id' => $toCategory->id,
        ]);

        $detailResponse = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/change-requests/{$changeRequest->id}");

        $detailResponse->assertOk()
            ->assertJsonPath('data.registration.runner.id', $runner->id)
            ->assertJsonPath('data.from_category.category_type.id', $fromCategory->category_type_id)
            ->assertJsonPath('data.to_category.category_type.id', $toCategory->category_type_id);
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
}
