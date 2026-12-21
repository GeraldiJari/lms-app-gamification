<?php

namespace App\Observers;

use App\Models\UserReward;
use App\Services\CollectionSetCompletionService;
use App\Services\NotificationService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class UserRewardObserver implements ShouldHandleEventsAfterCommit
{
    public function created(UserReward $userReward): void
    {
        $userReward->loadMissing([
            'user',
            'reward',
        ]);

        if (! $userReward->user) {
            return;
        }

        // Kirim notifikasi ketika Reward berhasil diperoleh.
        if ($userReward->reward) {
            app(NotificationService::class)->rewardAcquired(
                $userReward->user,
                $userReward->reward->name
            );
        }

        // Periksa apakah Reward ini melengkapi Collection Set.
        app(CollectionSetCompletionService::class)
            ->syncForUser(
                $userReward->user,
                (int) $userReward->reward_id
            );
    }
}
