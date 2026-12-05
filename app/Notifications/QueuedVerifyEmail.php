<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifikasi Email — Jatrilrun')
            ->view('emails.notification', [
                'title' => 'Verifikasi alamat emailmu',
                'body' => 'Terima kasih telah mendaftar di Jatrilrun. Klik tombol di bawah ini untuk memverifikasi alamat email dan mengaktifkan akunmu.',
                'actionText' => 'Verifikasi Email',
                'actionUrl' => $verificationUrl,
                'outro' => 'Jika kamu tidak merasa membuat akun di Jatrilrun, abaikan email ini.',
            ]);
    }
}
