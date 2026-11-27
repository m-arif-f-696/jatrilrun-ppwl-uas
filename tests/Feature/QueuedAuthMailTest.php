<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class QueuedAuthMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_email_is_queued_on_registered_event(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        event(new Registered($user));

        Notification::assertSentTo($user, QueuedVerifyEmail::class);
        $this->assertInstanceOf(ShouldQueue::class, new QueuedVerifyEmail);
    }

    public function test_password_reset_notification_is_queued(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $user->sendPasswordResetNotification('token');

        Notification::assertSentTo($user, QueuedResetPassword::class);
        $this->assertInstanceOf(ShouldQueue::class, new QueuedResetPassword('token'));
    }
}
