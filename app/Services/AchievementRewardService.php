<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserReward;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AchievementRewardService
{
    public function __construct(
        protected GamificationService $gamificationService
    ) {}

    public function distribute(
        User $user,
        UserAchievement $userAchievement
    ): int {
        return DB::transaction(function () use (
            $user,
            $userAchievement
        ) {
            $userAchievement = UserAchievement::query()
                ->with('achievement.rewards.reward')
                ->whereKey($userAchievement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($userAchievement->user_id !== $user->id) {
                throw new RuntimeException(
                    'Achievement bukan milik pengguna ini.'
                );
            }

            if ($userAchievement->status !== 'completed') {
                return 0;
            }

            $distributed = 0;

            foreach ($userAchievement->achievement->rewards as $reward) {
                switch ($reward->type) {

                    // REWARD POINTS
                    case 'points':

                        $rewardData = $reward->reward_data;

                        if (! is_array($rewardData)) {
                            throw new RuntimeException(
                                'Data Achievement Points tidak valid.'
                            );
                        }

                        $amount = (int) ($rewardData['amount'] ?? 0);

                        if ($amount <= 0) {
                            throw new RuntimeException(
                                'Jumlah Achievement Points harus lebih dari 0.'
                            );
                        }

                        $awarded = $this->gamificationService->awardPoints(
                            $user,
                            $userAchievement,
                            $amount,
                            'Reward Achievement: '
                                . $userAchievement->achievement->name,
                            'achievement_reward_' . $reward->id
                        );

                        if ($awarded) {
                            $distributed++;
                        }

                        break;

                    // REWARD ITEM
                    case 'item':

                        $item = $reward->reward;

                        if (! $item) {
                            throw new RuntimeException(
                                'Item Achievement Reward tidak ditemukan.'
                            );
                        }

                        if (! $item->is_active) {
                            throw new RuntimeException(
                                'Item Achievement Reward tidak aktif: '
                                    . $item->name
                            );
                        }

                        if (! in_array($item->type, [
                            'avatar',
                            'frame',
                            'title',
                            'decoration',
                        ], true)) {
                            throw new RuntimeException(
                                'Jenis item Achievement Reward tidak valid.'
                            );
                        }

                        // Hindari kepemilikan item ganda.
                        $userReward = UserReward::firstOrCreate(
                            [
                                'user_id' => $user->id,
                                'reward_id' => $item->id,
                            ],
                            [
                                'source_type' =>
                                    $userAchievement->getMorphClass(),
                                'source_id' => $userAchievement->id,
                                'acquired_at' => now(),
                            ]
                        );

                        if ($userReward->wasRecentlyCreated) {
                            $distributed++;
                        }

                        break;

                    default:

                        throw new RuntimeException(
                            'Jenis Achievement Reward belum didukung: '
                                . $reward->type
                        );
                }
            }

            return $distributed;
        });
    }
}
