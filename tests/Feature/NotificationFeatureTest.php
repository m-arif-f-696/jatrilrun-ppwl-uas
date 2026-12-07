<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendNotificationEmail;
use App\Jobs\SendNotificationPush;
use App\Mail\NotificationMail;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class NotificationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_dedupe_key_returns_existing_notification_without_duplicate_delivery(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $service = app(NotificationService::class);

        $first = $service->send($user, 'Judul', 'Pesan', ['in_app'], type: NotificationType::EVENT_REMINDER, dedupeKey: 'event.reminder:test');
        $second = $service->send($user, 'Judul lain', 'Pesan lain', ['in_app'], type: NotificationType::EVENT_REMINDER, dedupeKey: 'event.reminder:test');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('notifications', 1);
        Queue::assertNothingPushed();
    }

    public function test_send_creates_notification_deliveries_and_dispatches_external_jobs(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $notification = app(NotificationService::class)->send(
            $user,
            'Judul',
            'Pesan',
            ['in_app', 'email', 'push']
        );

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseCount('notification_deliveries', 2);
        Queue::assertPushed(SendNotificationEmail::class);
        Queue::assertPushed(SendNotificationPush::class);
    }

    public function test_notification_inbox_uses_cursor_and_excludes_non_in_app_notifications(): void
    {
        $user = User::factory()->create();
        $this->createNotification($user, ['in_app'], 'First');
        $this->createNotification($user, ['in_app'], 'Second');
        $this->createNotification($user, ['email'], 'Email only');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('has_more', true);
    }

    public function test_user_cannot_read_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $this->createNotification($owner, ['in_app']);

        $this->actingAs($otherUser, 'sanctum')
            ->patchJson("/api/notifications/{$notification->id}/read")
            ->assertNotFound();
    }

    public function test_marking_notification_as_read_is_idempotent(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user, ['in_app']);

        $firstResponse = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id)
            ->assertJsonStructure(['data' => ['read_at']]);

        $readAt = Notification::query()->findOrFail($notification->id)->read_at;
        $this->assertIsString($firstResponse->json('data.read_at'));

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('data.read_at', $readAt->toIso8601String());
    }

    public function test_email_job_is_idempotent(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $notification = $this->createNotification($user, ['email']);
        NotificationDelivery::create([
            'notification_id' => $notification->id,
            'channel' => 'email',
            'status' => NotificationStatus::PENDING->value,
        ]);

        $job = new SendNotificationEmail($notification->id);
        $job->handle();
        $job->handle();

        Mail::assertSent(NotificationMail::class, 1);
        $this->assertDatabaseHas('notification_deliveries', [
            'notification_id' => $notification->id,
            'status' => NotificationStatus::SENT->value,
            'attempts' => 1,
        ]);
    }

    public function test_email_job_renders_and_sends_notification_mail_without_message_collision(): void
    {
        config(['mail.default' => 'array']);
        app('mail.manager')->forgetMailers();

        $user = User::factory()->create(['email' => 'runner-mail@example.com']);
        $notification = $this->createNotification($user, ['email'], 'Pembayaran diverifikasi');
        NotificationDelivery::create([
            'notification_id' => $notification->id,
            'channel' => 'email',
            'status' => NotificationStatus::PENDING->value,
        ]);

        (new SendNotificationEmail($notification->id))->handle();

        $this->assertDatabaseHas('notification_deliveries', [
            'notification_id' => $notification->id,
            'channel' => 'email',
            'status' => NotificationStatus::SENT->value,
        ]);
    }

    public function test_push_job_removes_invalid_tokens_and_marks_delivery_failed_when_none_succeed(): void
    {
        config(['notifications.push_enabled' => true]);

        $user = User::factory()->create();
        $notification = $this->createNotification($user, ['push']);
        $delivery = NotificationDelivery::create([
            'notification_id' => $notification->id,
            'channel' => 'push',
            'status' => NotificationStatus::PENDING->value,
        ]);
        $validToken = DeviceToken::create(['user_id' => $user->id, 'token' => 'valid']);
        $invalidToken = DeviceToken::create(['user_id' => $user->id, 'token' => 'invalid']);

        $sender = Mockery::mock(PushSender::class);
        $sender->shouldReceive('send')->once()->andReturn([
            'sent' => 0,
            'invalid_tokens' => ['invalid'],
            'transient_failures' => 0,
        ]);

        (new SendNotificationPush($notification->id))->handle($sender);

        $this->assertDatabaseHas('device_tokens', ['id' => $validToken->id]);
        $this->assertDatabaseMissing('device_tokens', ['id' => $invalidToken->id]);
        $this->assertDatabaseHas('notification_deliveries', [
            'id' => $delivery->id,
            'status' => NotificationStatus::FAILED->value,
        ]);
    }

    public function test_push_job_marks_delivery_failed_without_device_tokens(): void
    {
        config(['notifications.push_enabled' => true]);

        $user = User::factory()->create();
        $notification = $this->createNotification($user, ['push']);
        NotificationDelivery::create([
            'notification_id' => $notification->id,
            'channel' => 'push',
            'status' => NotificationStatus::PENDING->value,
        ]);
        $sender = Mockery::mock(PushSender::class);
        $sender->shouldNotReceive('send');

        (new SendNotificationPush($notification->id))->handle($sender);

        $this->assertDatabaseHas('notification_deliveries', [
            'notification_id' => $notification->id,
            'status' => NotificationStatus::FAILED->value,
            'error' => 'Tidak ada token device.',
        ]);
    }

    private function createNotification(User $user, array $channels, string $title = 'Title'): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => 'Message',
            'channels' => $channels,
        ]);
    }
}
