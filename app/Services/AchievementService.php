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

            // Total Points pengguna.
            $totalPoints = (int) (
                Point::query()
                    ->where('user_id', $lockedUser->id)
                    ->value('total_points') ?? 0
            );

            // Hanya kategori yang didukung evaluator otomatis.
            $achievements = Achievement::query()
                ->where('is_active', true)
                ->whereIn('type', [
                    'activity',
                    'point',
                    'milestone',
                ])
                ->get();

            $completedCount = 0;
            $now = now();

            foreach ($achievements as $achievement) {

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

                    default => [],
                };

                $criteria = $achievement->criteria;

                if (
                    empty($allowedKeys)
                    || ! is_array($criteria)
                    || empty($criteria)
                ) {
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

                // Tidak memproses ulang Achievement yang selesai.
                if ($userAchievement->status === 'completed') {
                    continue;
                }

                $progress = [];
                $allCriteriaMet = true;
                $validCriteriaCount = 0;

                foreach ($criteria as $criterion) {

                    if (! is_array($criterion)) {
                        $allCriteriaMet = false;
                        continue;
                    }

                    $key = $criterion['key'] ?? null;

                    $requiredValue = (int) (
                        $criterion['value'] ?? 0
                    );

                    // Validasi kriteria.
                    if (
                        ! is_string($key)
                        || ! in_array($key, $allowedKeys, true)
                        || $requiredValue <= 0
                    ) {
                        $allCriteriaMet = false;
                        continue;
                    }

                    $validCriteriaCount++;

                    // Nilai aktual.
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

                // Minimal harus ada satu kriteria valid.
                if ($validCriteriaCount === 0) {
                    continue;
                }

                $userAchievement->progress = $progress;
                $userAchievement->started_at ??= $now;

                if ($allCriteriaMet) {
                    $userAchievement->status = 'completed';
                    $userAchievement->completed_at = $now;
                }

                $userAchievement->save();

                // Distribusi reward hanya ketika pertama selesai.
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
