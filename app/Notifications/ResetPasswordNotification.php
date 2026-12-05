<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Zawodozapis – ustawienie hasła')
            ->greeting('Dzień dobry!')
            ->line('Otrzymaliśmy prośbę o ustawienie hasła do panelu organizatora.')
            ->action('Ustaw hasło', $url)
            ->line('Link jest ważny przez 60 minut.')
            ->line('Jeżeli to nie Ty, zignoruj tę wiadomość — Twoje hasło pozostanie bez zmian.')
            ->salutation('Zawodozapis');
    }
}
