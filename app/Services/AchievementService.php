<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\MaterialProgress;
use App\Models\Point;
use App\Models\QuizAttempt;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Support\Facades\DB;

class AchievementService
{
    protected AchievementRewardService $rewardService;

    public function __construct(
        AchievementRewardService $rewardService
    ) {
        $this->rewardService = $rewardService;
    }

    public function syncProgress(User $user): int
    {
        return DB::transaction(function () use ($user) {

            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Mengumpulkan data aktivitas pengguna.
            $activityCounts = [
                'materials_completed' => MaterialProgress::query()
                    ->where('user_id', $lockedUser->id)
                    ->whereNotNull('completed_at')
                    ->distinct()
                    ->count('material_id'),

                'assignments_submitted' => Submission::query()
                    ->where('user_id', $lockedUser->id)
                    ->whereNotNull('submitted_at')
                    ->distinct()
                    ->count('assignment_id'),

                'quizzes_completed' => QuizAttempt::query()
                    ->where('user_id', $lockedUser->id)
                    ->whereNotNull('finished_at')
                    ->distinct()
                    ->count('quiz_id'),
            ];

            // Mengambil total Points pengguna.
            $totalPoints = (int) (
                Point::query()
                    ->where('user_id', $lockedUser->id)
                    ->value('total_points') ?? 0
            );

            $achievements = Achievement::query()
                ->where('is_active', true)
                ->get();

            $completedCount = 0;
            $now = now();

            foreach ($achievements as $achievement) {

                // Menentukan kriteria yang didukung berdasarkan tipe.
                $allowedKeys = match ($achievement->type) {

                    'activity' => [
                        'materials_completed',
                        'assignments_submitted',
                        'quizzes_completed',
                    ],

                    'point' => [
                        'points_total',
                    ],

                    'milestone' => [
                        'materials_completed',
                        'assignments_submitted',
                        'quizzes_completed',
                        'points_total',
                    ],

                    // Special diberikan secara manual.
                    // Challenge dan Leaderboard menunggu evaluator tersendiri.
                    default => [],
                };

                if (empty($allowedKeys)) {
                    continue;
                }

                $criteria = $achievement->criteria;

                if (! is_array($criteria) || empty($criteria)) {
                    continue;
                }

                $userAchievement = UserAchievement::firstOrCreate(
                    [
                        'user_id' => $lockedUser->id,
                        'achievement_id' => $achievement->id,
                    ],
                    [
                        'progress' => [],
                        'status' => 'in_progress',
                        'started_at' => $now,
                    ]
                );

                $userAchievement = UserAchievement::query()
                    ->whereKey($userAchievement->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Achievement yang sudah selesai tidak diberikan ulang.
                if ($userAchievement->status === 'completed') {
                    continue;
                }

                $progress = [];
                $allCriteriaMet = true;

                foreach ($criteria as $criterion) {

                    if (! is_array($criterion)) {
                        $allCriteriaMet = false;
                        continue;
                    }

                    $key = $criterion['key'] ?? null;
                    $requiredValue = (int) (
                        $criterion['value'] ?? 0
                    );

                    if (
                        ! is_string($key)
                        || $requiredValue <= 0
                        || ! in_array($key, $allowedKeys, true)
                    ) {
                        $allCriteriaMet = false;
                        continue;
                    }

                    // Mengambil nilai aktual berdasarkan jenis kriteria.
                    $currentValue = match ($key) {

                        'materials_completed',
                        'assignments_submitted',
                        'quizzes_completed' =>
                            $activityCounts[$key],

                        'points_total' =>
                            $totalPoints,

                        default => 0,
                    };

                    $progress[$key] = $currentValue;

                    if ($currentValue < $requiredValue) {
                        $allCriteriaMet = false;
                    }
                }

                $userAchievement->progress = $progress;
                $userAchievement->started_at ??= $now;

                if ($allCriteriaMet) {
                    $userAchievement->status = 'completed';
                    $userAchievement->completed_at = $now;
                }

                $userAchievement->save();

                // Distribusi reward hanya ketika pertama kali selesai.
                if ($allCriteriaMet) {

                    $this->rewardService->distribute(
                        $lockedUser,
                        $userAchievement
                    );

                    $completedCount++;
                }
            }

            return $completedCount;
        });
    }
}
