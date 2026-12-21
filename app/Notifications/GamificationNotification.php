<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GamificationNotification extends Notification
{
    use Queueable;

    protected array $notificationData;

    public function __construct(array $notificationData)
    {
        $this->notificationData = $notificationData;
    }

    /**
     * Gunakan database sebagai media penyimpanan notifikasi.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Data yang disimpan ke kolom notifications.data.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->notificationData['title'],
            'message' => $this->notificationData['message'],
            'icon' => $this->notificationData['icon'] ?? 'bell',
            'url' => $this->notificationData['url'] ?? null,
            'category' => $this->notificationData['category'] ?? 'general',
        ];
    }
}
