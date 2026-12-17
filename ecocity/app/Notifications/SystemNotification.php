<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Внутреннее уведомление платформы (канал database).
 */
class SystemNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $event,
        public string $text,
        public ?string $url = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'text' => $this->text,
            'url' => $this->url,
        ];
    }
}
