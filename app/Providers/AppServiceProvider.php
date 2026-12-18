<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\UserReward;
use App\Observers\UserRewardObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        UserReward::observe(UserRewardObserver::class);
    }
}
