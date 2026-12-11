<?php

namespace Tests\Feature;

use App\Jobs\StoreContactMessage;
use App\Models\ContactMessage;
use App\Models\User;
use Database\Seeders\ContactMessageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_submit_a_contact_message(): void
    {
        config(['queue.default' => 'database']);
        $payload = [
            'full_name' => 'Nadia Putri',
            'email' => 'nadia@example.test',
            'subject' => 'Pertanyaan event',
            'message' => 'Apakah pendaftaran masih dibuka?',
        ];

        $this->get(route('contact.create'))
            ->assertOk()
            ->assertSee('Fullname')
            ->assertSee('Email')
            ->assertSee('Subjek')
            ->assertSee('Message')
            ->assertSee('id="full_name"', false)
            ->assertSee('id="email"', false)
            ->assertSee('id="subject"', false)
            ->assertSee('id="message"', false)
            ->assertSee(route('contact.store'));

        $this->post(route('contact.store'), $payload)
            ->assertRedirect(route('contact.create'))
            ->assertSessionHas('status', 'Pesan sudah masuk antrean dan akan diproses. Terima kasih sudah menghubungi kami.');

        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('contact_messages', 0);

        $this->artisan('queue:work', ['--once' => true])
            ->assertExitCode(0);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('contact_messages', $payload);
    }

    public function test_queued_contact_message_is_saved_once_when_the_job_runs(): void
    {
        $contactMessageId = (string) Str::uuid();
        $payload = [
            'full_name' => 'Nadia Putri',
            'email' => 'nadia@example.test',
            'subject' => 'Pertanyaan event',
            'message' => 'Apakah pendaftaran masih dibuka?',
        ];
        $job = new StoreContactMessage($contactMessageId, $payload);

        $job->handle();
        $job->handle();

        $this->assertDatabaseCount('contact_messages', 1);
        $this->assertDatabaseHas('contact_messages', [
            'id' => $contactMessageId,
            ...$payload,
        ]);
    }

    public function test_contact_message_seeder_creates_sample_inbox_messages(): void
    {
        $this->seed(ContactMessageSeeder::class);

        $this->assertDatabaseCount('contact_messages', 5);
    }

    public function test_public_contact_submission_requires_valid_fields(): void
    {
        Queue::fake();

        $this->followingRedirects()
            ->from(route('contact.create'))
            ->post(route('contact.store'), [
                'email' => 'bukan-email',
            ])
            ->assertOk()
            ->assertSee('The full name field is required.')
            ->assertSee('The email field must be a valid email address.')
            ->assertSee('Periksa kembali isian yang ditandai sebelum mengirim pesan.');

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_admin_and_superadmin_can_view_all_public_contact_messages(): void
    {
        $firstMessage = ContactMessage::factory()->create([
            'full_name' => 'Peserta Pertama',
            'email' => 'peserta1@example.test',
            'subject' => 'Pertanyaan jadwal',
            'message' => 'Pesan dari pengunjung pertama.',
        ]);
        $firstMessage->read_at = now();
        $firstMessage->save();
        $secondMessage = ContactMessage::factory()->create([
            'full_name' => 'Pengunjung Kedua',
            'email' => 'pengunjung2@example.test',
            'subject' => 'Masukan website',
            'message' => 'Pesan dari pengunjung kedua.',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)
            ->get(route('admin.contact-messages.index'))
            ->assertOk()
            ->assertSee($firstMessage->full_name)
            ->assertSee($firstMessage->email)
            ->assertSee($firstMessage->subject)
            ->assertSee($firstMessage->message)
            ->assertSee($secondMessage->full_name)
            ->assertSee($secondMessage->message)
            ->assertSee('Total pesan')
            ->assertSee('Belum dibaca')
            ->assertSee('Sudah dibaca')
            ->assertSee('Detail pesan')
            ->assertViewHas('totalMessages', 2)
            ->assertViewHas('unreadMessages', 1);

        $this->actingAs($superAdmin)
            ->get(route('superadmin.contact-messages.index'))
            ->assertOk()
            ->assertSee($firstMessage->full_name)
            ->assertSee($secondMessage->full_name);
    }

    public function test_admin_reading_a_contact_message_updates_the_global_unread_status(): void
    {
        $message = ContactMessage::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)
            ->postJson(route('admin.contact-messages.read', ['contactMessage' => $message->id]))
            ->assertOk()
            ->assertJsonPath('data.id', $message->id)
            ->assertJsonPath('unread_count', 0);

        $readAt = $message->fresh()->read_at;
        $this->assertNotNull($readAt);

        $this->actingAs($superAdmin)
            ->get(route('superadmin.contact-messages.index'))
            ->assertOk()
            ->assertViewHas('unreadMessages', 0)
            ->assertSee('Sudah dibaca');

        $this->actingAs($superAdmin)
            ->postJson(route('superadmin.contact-messages.read', ['contactMessage' => $message->id]))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame($readAt->toIso8601String(), $message->fresh()->read_at->toIso8601String());
    }

    public function test_contact_message_content_is_escaped_in_the_admin_inbox(): void
    {
        ContactMessage::factory()->create([
            'message' => '<script>alert(1)</script>',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.contact-messages.index'))
            ->assertOk()
            ->assertSee('alert(1)')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_runner_cannot_view_contact_messages(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $message = ContactMessage::factory()->create();

        $this->get(route('admin.contact-messages.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($runner)
            ->get(route('admin.contact-messages.index'))
            ->assertForbidden();

        $this->actingAs($runner)
            ->postJson(route('admin.contact-messages.read', ['contactMessage' => $message->id]))
            ->assertForbidden();
    }
}
