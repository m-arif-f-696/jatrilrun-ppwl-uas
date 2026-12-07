<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionListTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_list_returns_summary_fields_and_status_counts(): void
    {
        $runner = User::factory()->create([
            'name' => 'Budi Runner',
            'role' => 'runner',
        ]);
        $event = $this->createEvent('Mountain Challenge');
        $categoryType = CategoryType::query()->create([
            'name' => '10K',
            'color' => '#123456',
            'distance_km' => 10,
        ]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => 150000,
            'quota' => 100,
            'max_participant' => 100,
        ]);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
        ]);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 150000,
            'payment_method' => PaymentMethod::QRIS->value,
            'payment_status' => PaymentStatus::PENDING->value,
        ]);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 150000,
            'payment_method' => PaymentMethod::TRANSFER_BANK->value,
            'payment_status' => PaymentStatus::APPROVED->value,
        ]);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REFUND->value,
            'direction' => TransactionDirection::OUT->value,
            'amount' => 50000,
            'payment_status' => PaymentStatus::REJECTED->value,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'superadmin']), 'sanctum')
            ->getJson('/api/transactions');

        $response->assertOk()
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('counts.approved', 1)
            ->assertJsonPath('counts.rejected', 1)
            ->assertJsonPath('data.0.runner_name', 'Budi Runner')
            ->assertJsonPath('data.0.event_name', 'Mountain Challenge')
            ->assertJsonPath('data.0.category_name', '10K')
            ->assertJsonStructure([
                'data' => [[
                    'runner_name',
                    'event_name',
                    'category_name',
                    'amount',
                    'payment_method',
                    'payment_status',
                    'direction',
                    'transaction_type',
                ]],
            ]);
    }

    public function test_transaction_list_filters_by_status_and_searches_runner_or_event_name(): void
    {
        $runner = User::factory()->create([
            'name' => 'Searchable Runner',
            'role' => 'runner',
        ]);
        $event = $this->createEvent('Searchable Event');
        $categoryType = CategoryType::query()->create([
            'name' => '21K',
            'color' => '#123456',
            'distance_km' => 21,
        ]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => 200000,
            'quota' => 100,
            'max_participant' => 100,
        ]);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
        ]);
        Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 200000,
            'payment_method' => PaymentMethod::QRIS->value,
            'payment_status' => PaymentStatus::PENDING->value,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'superadmin']), 'sanctum')
            ->getJson('/api/transactions?payment_status=PENDING&search=Searchable%20Event');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event_name', 'Searchable Event');
    }

    public function test_transaction_detail_includes_runner_event_and_category_names(): void
    {
        $runner = User::factory()->create([
            'name' => 'Detail Runner',
            'role' => 'runner',
        ]);
        $event = $this->createEvent('Detail Event');
        $categoryType = CategoryType::query()->create([
            'name' => '42K',
            'color' => '#123456',
            'distance_km' => 42,
        ]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => 300000,
            'quota' => 100,
            'max_participant' => 100,
        ]);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'bib_number' => 'JR-101',
        ]);
        $transaction = Transaction::query()->create([
            'registration_id' => $registration->id,
            'transaction_type' => TransactionType::REGISTRATION->value,
            'direction' => TransactionDirection::IN->value,
            'amount' => 300000,
            'payment_method' => PaymentMethod::QRIS->value,
            'payment_status' => PaymentStatus::APPROVED->value,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'superadmin']), 'sanctum')
            ->getJson("/api/transactions/{$transaction->id}");

        $response->assertOk()
            ->assertJsonPath('data.registration.runner.name', 'Detail Runner')
            ->assertJsonPath('data.registration.event.name', 'Detail Event')
            ->assertJsonPath('data.registration.category.name', '42K')
            ->assertJsonPath('data.registration.bib_number', 'JR-101');
    }

    private function createEvent(string $name): Event
    {
        return Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => $name,
            'type' => 'trail_run',
            'start_date' => '2026-11-10 08:00:00',
            'end_date' => '2026-11-10 17:00:00',
            'start_location' => 'Bandung',
            'latitude' => '6.91746400',
            'longitude' => '107.61912300',
            'description' => 'Test event description',
            'refund_terms' => '2026-10-27 00:00:00',
            'refund_percentage' => '50.00',
            'status' => 'published',
            'registration_open_at' => '2026-09-01 00:00:00',
            'registration_close_at' => '2026-11-01 23:59:59',
        ]);
    }
}
