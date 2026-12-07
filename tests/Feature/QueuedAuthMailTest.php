<?php

namespace Tests\Feature;

use App\Mail\NotificationMail;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_auth_and_notification_emails_use_jatrilrun_template_and_web_links(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'runner@example.com']);

        $verifyMail = (new QueuedVerifyEmail)->toMail($user);
        $this->assertSame('emails.notification', $verifyMail->view);
        $this->assertStringContainsString('/email/verify/', $verifyMail->viewData['actionUrl']);
        $this->assertStringNotContainsString('/api/', $verifyMail->viewData['actionUrl']);

        $verifyHtml = $verifyMail->render();
        $this->assertStringContainsString('Salam hangat,', $verifyHtml);
        $this->assertStringContainsString('Tim Jatrilrun', $verifyHtml);
        $this->assertStringContainsString('Jatrilrun 2026. All Rights Reserved.', $verifyHtml);

        $resetMail = (new QueuedResetPassword('sample-token'))->toMail($user);
        $this->assertSame('emails.notification', $resetMail->view);
        $this->assertStringContainsString('/reset-password', $resetMail->viewData['actionUrl']);
        $this->assertStringNotContainsString('/api/', $resetMail->viewData['actionUrl']);

        $resetHtml = $resetMail->render();
        $this->assertStringContainsString('Tim Jatrilrun', $resetHtml);
        $this->assertStringContainsString('Jatrilrun 2026. All Rights Reserved.', $resetHtml);

        $notificationMail = new NotificationMail('Judul Notifikasi', 'Isi pesan notifikasi.');
        $notificationHtml = $notificationMail->render();
        $this->assertStringContainsString('Judul Notifikasi', $notificationHtml);
        $this->assertStringContainsString('Isi pesan notifikasi.', $notificationHtml);
        $this->assertStringContainsString('Tim Jatrilrun', $notificationHtml);
        $this->assertStringContainsString('Jatrilrun 2026. All Rights Reserved.', $notificationHtml);
    }
}
