<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $token)
    {
        $this->onQueue('mail');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation à REPES DIGITAL')
            ->greeting('Bonjour,')
            ->line('Vous êtes invité à créer votre compte sur la plateforme REPES DIGITAL.')
            ->action('Créer mon compte', route('register', ['token' => $this->token]))
            ->line('Ce lien expire dans 72 heures.')
            ->line('Si vous n’attendiez pas cette invitation, ignorez ce message.');
    }
}
