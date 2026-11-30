<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class RepesAlertNotification extends Notification
{
    public function __construct(public string $type, public string $message, public ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => $this->type, 'message' => $this->message, 'url' => $this->url];
    }
}
