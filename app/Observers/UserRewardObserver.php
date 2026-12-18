<?php

namespace App\Observers;

use App\Models\UserReward;
use App\Services\CollectionSetCompletionService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class UserRewardObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * Handle the UserReward "created" event.
     */
    public function created(UserReward $userReward): void
    {
        $userReward->loadMissing('user');

        if (! $userReward->user) {
            return;
        }

        app(CollectionSetCompletionService::class)
            ->syncForUser(
                $userReward->user,
                (int) $userReward->reward_id
            );
        
    }

    /**
     * Handle the UserReward "updated" event.
     */
    public function updated(UserReward $userReward): void
    {
        //
    }

    /**
     * Handle the UserReward "deleted" event.
     */
    public function deleted(UserReward $userReward): void
    {
        //
    }

    /**
     * Handle the UserReward "restored" event.
     */
    public function restored(UserReward $userReward): void
    {
        //
    }

    /**
     * Handle the UserReward "force deleted" event.
     */
    public function forceDeleted(UserReward $userReward): void
    {
        //
    }
}
