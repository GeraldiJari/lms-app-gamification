<?php

namespace App\Services;

use App\Models\Point;
use App\Models\PointRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    /**
     * Memberikan Points satu kali berdasarkan sumber dan rule.
     */
    public function awardPoints(
        User $user,
        Model $source,
        int $points,
        ?string $description = null,
        string $ruleKey = 'legacy'
    ): bool {
        if ($points <= 0) {
            return false;
        }

        return DB::transaction(function () use (
            $user,
            $source,
            $points,
            $description,
            $ruleKey
        ) {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $inserted = DB::table('point_logs')->insertOrIgnore([
                'user_id' => $lockedUser->id,
                'source_id' => $source->getKey(),
                'source_type' => $source->getMorphClass(),
                'rule_key' => $ruleKey,
                'points' => $points,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Jika sumber dan rule sudah pernah memberikan Points.
            if ($inserted === 0) {
                return false;
            }

            $point = Point::firstOrCreate(
                ['user_id' => $lockedUser->id],
                ['total_points' => 0]
            );

            $point = Point::query()
                ->whereKey($point->id)
                ->lockForUpdate()
                ->firstOrFail();

            $point->increment('total_points', $points);

            // Evaluasi Achievement setelah transaksi terluar selesai.
            DB::afterCommit(function () use ($lockedUser) {
                app(AchievementService::class)
                    ->syncProgress($lockedUser);
            });

            return true;
        });
    }

    /**
     * Memberikan Points berdasarkan PointRule aktif.
     */
    public function awardActivityPoints(
        User $user,
        Model $source,
        string $ruleKey,
        ?string $description = null
    ): bool {
        $rule = PointRule::query()
            ->where('key', $ruleKey)
            ->where('is_active', true)
            ->first();

        if (! $rule || $rule->points <= 0) {
            return false;
        }

        return $this->awardPoints(
            $user,
            $source,
            (int) $rule->points,
            $description ?? $rule->name,
            $rule->key
        );
    }

    /**
     * Sinkronisasi seluruh Achievement pengguna.
     */
    public function syncAchievements(User $user): int
    {
        return app(AchievementService::class)
            ->syncProgress($user);
    }

    // /**
    //  * Alias sementara untuk kompatibilitas kode lama.
    //  *
    //  * @deprecated Gunakan syncAchievements().
    //  */
    // public function syncBadges(User $user): int
    // {
    //     return $this->syncAchievements($user);
    // }

    // /**
    //  * Alias sementara untuk kompatibilitas kode lama.
    //  *
    //  * @deprecated Gunakan syncAchievements().
    //  */
    // public function syncActivityBadges(User $user): int
    // {
    //     return $this->syncAchievements($user);
    // }
}
