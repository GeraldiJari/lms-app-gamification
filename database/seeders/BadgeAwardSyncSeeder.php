<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Services\GamificationService;

class BadgeAwardSyncSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(GamificationService::class);

        $totalAwarded = 0;

        User::query()->chunkById(100, function ($users) use (
            $service,
            &$totalAwarded
        ) {
            foreach ($users as $user) {
                $totalAwarded += $service->syncBadges($user);
            }
        });

        $this->command->info(
            "Sinkronisasi selesai. Badge baru diberikan: {$totalAwarded}"
        );
    }
}
