<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $resetUrl = $this->resetUrl($notifiable);

        return (new MailMessage)
            ->subject('Reset Password — Jatrilrun')
            ->view('emails.notification', [
                'title' => 'Buat password baru',
                'body' => 'Kami menerima permintaan untuk mereset password akun Jatrilrun kamu. Klik tombol di bawah ini untuk membuat password baru.',
                'actionText' => 'Reset Password',
                'actionUrl' => $resetUrl,
                'outro' => 'Tautan reset password ini berlaku selama '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' menit. Jika kamu tidak meminta reset password, abaikan email ini.',
            ]);
    }
}
