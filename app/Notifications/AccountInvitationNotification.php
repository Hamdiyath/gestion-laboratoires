<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountInvitationNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('invitation.show', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $hours = intdiv((int) config('auth.passwords.invitations.expire'), 60);

        return (new MailMessage)
            ->subject('Activation de votre compte')
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line('Un compte vient d\'être créé pour vous sur la plateforme de gestion des laboratoires.')
            ->action('Choisir mon mot de passe', $url)
            ->line('Ce lien est personnel, valable '.$hours.' heures et ne peut être utilisé qu\'une seule fois.')
            ->line('Si vous ne vous attendiez pas à ce message, ignorez-le.')
            ->salutation('Gestion des laboratoires');
    }
}
