<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail envoyé après l'import : la personne peut s'inscrire si elle le souhaite. */
class RegistrationOpenNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vous pouvez vous inscrire')
            ->line('Vous figurez sur la liste des professeurs de la plateforme de gestion des laboratoires.')
            ->action('M\'inscrire', route('registration.create'))
            ->line('L\'inscription est facultative.')
            ->salutation('Gestion des laboratoires');
    }
}
