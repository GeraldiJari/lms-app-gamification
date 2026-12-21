<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\GamificationNotification;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class NotificationService
{
    /**
     * Mengirim notifikasi gamifikasi kepada user.
     */
    public function send(User $user, array $data): void
    {
        $requiredFields = [
            'title',
            'message',
        ];

        foreach ($requiredFields as $field) {
            if (
                ! isset($data[$field]) ||
                ! is_string($data[$field]) ||
                trim($data[$field]) === ''
            ) {
                throw new InvalidArgumentException(
                    "Notification field '{$field}' wajib diisi."
                );
            }
        }

        $user->notify(
            new GamificationNotification($data)
        );
    }

    /**
     * Notifikasi ketika Achievement selesai.
     */
    public function achievementUnlocked(
        User $user,
        string $achievementName
    ): void {
        $this->send($user, [
            'title' => 'Achievement Unlocked!',
            'message' => "Kamu berhasil menyelesaikan Achievement: {$achievementName}.",
            'icon' => 'trophy',
            'category' => 'achievement',
            'url' => '/learning/profile',
        ]);
    }

    /**
     * Notifikasi ketika Reward diperoleh.
     */
    public function rewardAcquired(
        User $user,
        string $rewardName
    ): void {
        $this->send($user, [
            'title' => 'New Item Acquired!',
            'message' => "Kamu mendapatkan Reward: {$rewardName}.",
            'icon' => 'gift',
            'category' => 'reward',
            'url' => '/learning/profile?tab=history',
        ]);
    }

    /**
     * Notifikasi ketika Collection Set selesai.
     */
    public function collectionCompleted(
        User $user,
        string $collectionName
    ): void {
        $this->send($user, [
            'title' => 'Collection Completed!',
            'message' => "Kamu berhasil menyelesaikan Collection Set: {$collectionName}.",
            'icon' => 'layers',
            'category' => 'collection',
            'url' => '/learning/profile?tab=collections',
        ]);
    }

    /**
     * Notifikasi ketika user memperoleh poin.
     */
    public function pointsReceived(
        User $user,
        int $points,
        ?string $description = null
    ): void {
        if ($points <= 0) {
            return;
        }

        $message = "Kamu memperoleh {$points} poin.";

        if ($description) {
            $message .= " {$description}";
        }

        $this->send($user, [
            'title' => 'Points Received!',
            'message' => $message,
            'icon' => 'star',
            'category' => 'points',
            'url' => '/learning/profile',
        ]);
    }
}
