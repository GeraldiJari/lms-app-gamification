<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAchievement;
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
