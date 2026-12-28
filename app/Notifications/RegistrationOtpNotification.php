<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail contenant le code à usage unique. */
class RegistrationOtpNotification extends Notification
{
    public function __construct(public string $code, public int $minutes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre code d\'inscription')
            ->line('Votre code : '.$this->code)
            ->line('Il est valable '.$this->minutes.' minutes et ne sert qu\'une fois.')
            ->line('Si vous n\'avez rien demandé, ignorez ce message.')
            ->salutation('Gestion des laboratoires');
    }
}
