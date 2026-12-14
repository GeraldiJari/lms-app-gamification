<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserBadge;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AchievementRewardService
{
    public function __construct(
        protected GamificationService $gamificationService
    ) {}

    /**
     * Distribusikan seluruh reward dari Achievement
     * yang berhasil diselesaikan pengguna.
     *
     * @return int Jumlah reward baru yang berhasil diberikan.
     */
    public function distribute(
        User $user,
        UserAchievement $userAchievement
    ): int {
        return DB::transaction(function () use (
            $user,
            $userAchievement
        ) {
            $userAchievement = UserAchievement::query()
                ->with('achievement.rewards')
                ->whereKey($userAchievement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($userAchievement->user_id !== $user->id) {
                throw new RuntimeException(
                    'Achievement bukan milik pengguna tersebut.'
                );
            }

            if ($userAchievement->status !== 'completed') {
                return 0;
            }

            $distributed = 0;

            foreach ($userAchievement->achievement->rewards as $reward) {

                $rewardData = $reward->reward_data;

                if (! is_array($rewardData)) {
                    throw new RuntimeException(
                        'Data Achievement Reward tidak valid.'
                    );
                }

                switch ($reward->type) {

                    case 'points':

                        $amount = (int) ($rewardData['amount'] ?? 0);

                        if ($amount <= 0) {
                            throw new RuntimeException(
                                'Jumlah Points tidak valid.'
                            );
                        }

                        $awarded = $this->gamificationService->awardPoints(
                            $user,
                            $userAchievement,
                            $amount,
                            'Reward Achievement: ' .
                                $userAchievement->achievement->name,
                            'achievement_reward_' . $reward->id
                        );

                        if ($awarded) {
                            $distributed++;
                        }

                        break;

                    case 'badge':

                        $badgeId = (int) ($rewardData['badge_id'] ?? 0);

                        $badge = Badge::find($badgeId);

                        if (! $badge) {
                            throw new RuntimeException(
                                'Badge pada Achievement Reward tidak ditemukan.'
                            );
                        }

                        $userBadge = UserBadge::firstOrCreate(
                            [
                                'user_id' => $user->id,
                                'badge_id' => $badge->id,
                            ],
                            [
                                'earned_at' => now(),
                            ]
                        );

                        if ($userBadge->wasRecentlyCreated) {
                            $distributed++;
                        }

                        break;

                    default:

                        throw new RuntimeException(
                            'Jenis Achievement Reward belum didukung: ' .
                                $reward->type
                        );
                }
            }

            return $distributed;
        });
    }
}
