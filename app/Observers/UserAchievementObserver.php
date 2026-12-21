<?php

namespace App\Observers;

use App\Models\UserAchievement;
use App\Services\NotificationService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class UserAchievementObserver implements ShouldHandleEventsAfterCommit
{
    public function created(UserAchievement $userAchievement): void
    {
        if ($userAchievement->status === 'completed') {
            $this->sendAchievementNotification($userAchievement);
        }
    }

    public function updated(UserAchievement $userAchievement): void
    {
        if (
            $userAchievement->wasChanged('status') &&
            $userAchievement->status === 'completed'
        ) {
            $this->sendAchievementNotification($userAchievement);
        }
    }

    private function sendAchievementNotification(
        UserAchievement $userAchievement
    ): void {
        $userAchievement->loadMissing([
            'user',
            'achievement',
        ]);

        if (
            ! $userAchievement->user ||
            ! $userAchievement->achievement
        ) {
            return;
        }

        app(NotificationService::class)->achievementUnlocked(
            $userAchievement->user,
            $userAchievement->achievement->name
        );
    }
}
