<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Models\UserReward;
use App\Models\UserAchievement;
use App\Models\UserCollectionSet;

use App\Observers\UserRewardObserver;
use App\Observers\UserAchievementObserver;
use App\Observers\UserCollectionSetObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        UserReward::observe(UserRewardObserver::class);

        UserAchievement::observe(UserAchievementObserver::class);

        UserCollectionSet::observe(UserCollectionSetObserver::class);
    }
}
