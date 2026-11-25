<?php

namespace Tests\Feature;

use App\Enums\RaceResultStatus;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\RaceResult;
use App\Models\Registration;
use App\Models\Runner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaceResultPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_results_of_completed_event_are_ordered_and_hide_private_data(): void
    {
        $event = $this->createEvent('completed');
        $tenK = $this->createCategory($event, '10K', 10);
        $fiveK = $this->createCategory($event, '5K', 5);

        $this->createResult($event, $tenK, 'Dimas', '2002', RaceResultStatus::DNF, null, 'male');
        $this->createResult($event, $tenK, 'Nadia', '2001', RaceResultStatus::FINISHED, 3600, 'female', overallRank: 2, categoryRank: 1);
        $this->createResult($event, $fiveK, 'Cepat', '1001', RaceResultStatus::FINISHED, 1800, 'male', overallRank: 1, categoryRank: 1);

        $response = $this->getJson("/api/events/{$event->slug}/results");

        $response->assertOk()
            ->assertJsonPath('event.name', $event->name)
            ->assertJsonPath('categories.0.name', '5K')
            ->assertJsonPath('categories.1.name', '10K')
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Cepat')
            ->assertJsonPath('data.0.finish_time', '00:30:00')
            ->assertJsonPath('data.0.category', '5K')
            ->assertJsonPath('data.1.name', 'Nadia')
            ->assertJsonPath('data.1.gender', 'female')
            ->assertJsonPath('data.2.name', 'Dimas')
            ->assertJsonPath('data.2.status', 'DNF')
            ->assertJsonPath('data.2.finish_time', null);

        $this->assertStringNotContainsString('@', $response->getContent(), 'Email peserta tidak boleh bocor.');
        $this->assertArrayNotHasKey('registration_id', $response->json('data.0'));
    }

    public function test_results_are_hidden_until_event_is_completed(): void
    {
        $event = $this->createEvent('published');
        $category = $this->createCategory($event, '10K', 10);
        $this->createResult($event, $category, 'Nadia', '1', RaceResultStatus::FINISHED, 3600, 'female', overallRank: 1, categoryRank: 1);

        $this->getJson("/api/events/{$event->slug}/results")->assertNotFound();
        $this->getJson('/api/events/slug-tidak-ada/results')->assertNotFound();
    }

    public function test_completed_events_are_listed_publicly_with_status_filter(): void
    {
        $completed = $this->createEvent('completed');
        $this->createEvent('published');

        $this->getJson('/api/events?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $completed->id)
            ->assertJsonPath('data.0.status', 'completed');
    }

    public function test_result_pages_render_for_event_and_category(): void
    {
        $event = $this->createEvent('completed');
        $category = $this->createCategory($event, '10K', 10);

        $this->get('/results')->assertOk();
        $this->get("/results/{$event->slug}")->assertOk();
        $this->get("/results/{$event->slug}/{$category->id}")->assertOk();
        $this->get("/results/{$event->slug}/bukan-uuid")->assertNotFound();
    }

    private function createEvent(string $status): Event
    {
        return Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Public Result Event '.uniqid(),
            'slug' => 'public-result-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->subDays(3),
            'end_date' => now()->subDays(2),
            'status' => $status,
        ]);
    }

    private function createCategory(Event $event, string $name, int $distance): Category
    {
        $type = CategoryType::query()->create(['name' => $name, 'color' => '#FF0000', 'distance_km' => $distance]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $type->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);
    }

    private function createResult(Event $event, Category $category, string $name, string $bib, RaceResultStatus $status, ?int $seconds, string $gender, ?int $overallRank = null, ?int $categoryRank = null): RaceResult
    {
        $runner = User::factory()->create(['role' => 'runner', 'name' => $name]);
        Runner::factory()->create(['id' => $runner->id, 'gender' => $gender]);

        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'bib_number' => $bib,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);

        return RaceResult::query()->create([
            'registration_id' => $registration->id,
            'status' => $status->value,
            'finish_time_seconds' => $seconds,
            'overall_rank' => $overallRank,
            'category_rank' => $categoryRank,
        ]);
    }
}
