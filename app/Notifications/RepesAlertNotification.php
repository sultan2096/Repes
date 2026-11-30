<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RepesAlertNotification extends Notification
{
    public function __construct(public string $type, public string $message, public ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(config('app.name').' — '.$this->message)
            ->greeting(__('repes.notifications.mail_greeting', ['name' => $notifiable->name ?? '']))
            ->line($this->message);

        if ($this->url) {
            $mail->action(__('repes.notifications.mail_action'), $this->url);
        }

        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => $this->type, 'message' => $this->message, 'url' => $this->url];
    }
}
