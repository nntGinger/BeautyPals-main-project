<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public function notify(User $recipient, string $type, string $title, string $body, array $data = []): Notification
    {
        return $recipient->userNotifications()->create([
            'type' => $type,
            'data' => ['title' => $title, 'message' => $body] + $data,
        ]);
    }
}
