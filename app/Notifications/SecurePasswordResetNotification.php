<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurePasswordResetNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $token,
        protected string $email
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $this->email,
        ]);

        return (new MailMessage)
            ->subject('Reset Kata Sandi Akun SIPENDAMPING')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna') . ',')
            ->line('Kami menerima permintaan untuk mereset kata sandi akun SIPENDAMPING Anda.')
            ->action('Reset Kata Sandi Sekarang', $resetUrl)
            ->line('Tautan ini hanya berlaku selama 15 menit dan hanya dapat digunakan satu kali.')
            ->line('Jika Anda tidak mengajukan permintaan ini, abaikan email ini.');
    }
}
