<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AcademicStatusNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url
    ) {
        $this->afterCommit = true;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
