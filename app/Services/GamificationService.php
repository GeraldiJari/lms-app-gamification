<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\Point;
use App\Models\PointRule;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    /**
     * Memberikan poin satu kali berdasarkan sumber dan rule.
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
            $point->refresh();

            $this->awardEligibleBadges(
                $lockedUser,
                (int) $point->total_points
            );

            return true;
        });
    }

    /**
     * Memberikan poin berdasarkan PointRule aktif.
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
     * Sinkronisasi badge berdasarkan total poin.
     */
    public function syncBadges(User $user): int
    {
        return DB::transaction(function () use ($user) {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $totalPoints = (int) (
                Point::where('user_id', $lockedUser->id)
                    ->value('total_points') ?? 0
            );

            $before = UserBadge::where('user_id', $lockedUser->id)
                ->whereHas('badge', fn ($query) => $query->where('type', 'point'))
                ->count();

            $this->awardEligibleBadges($lockedUser, $totalPoints);

            $after = UserBadge::where('user_id', $lockedUser->id)
                ->whereHas('badge', fn ($query) => $query->where('type', 'point'))
                ->count();

            return $after - $before;

        });
    }

    /**
     * Memberikan badge berdasarkan ambang poin.
     */
    private function awardEligibleBadges(
        User $user,
        int $totalPoints
    ): void {
        $badges = Badge::query()
            ->where('type', 'point')
            ->where('is_active', true)
            ->where('required_points', '<=', $totalPoints)
            ->orderBy('required_points')
            ->get();

        foreach ($badges as $badge) {
            UserBadge::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'badge_id' => $badge->id,
                ],
                [
                    'earned_at' => now(),
                ]
            );
        }
    }


    /**
     * Sinkronisasi badge berdasarkan aktivitas mahasiswa.
     */
    public function syncActivityBadges(User $user): int
    {
        return DB::transaction(function () use ($user) {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Total materi yang telah diselesaikan.
            $materialCount = \App\Models\MaterialProgress::query()
                ->where('user_id', $lockedUser->id)
                ->whereNotNull('completed_at')
                ->distinct()
                ->count('material_id');

            // Total tugas yang telah dikumpulkan.
            $assignmentCount = \App\Models\Submission::query()
                ->where('user_id', $lockedUser->id)
                ->whereNotNull('submitted_at')
                ->distinct()
                ->count('assignment_id');

            // Total kuis yang telah diselesaikan.
            $quizCount = \App\Models\QuizAttempt::query()
                ->where('user_id', $lockedUser->id)
                ->whereNotNull('finished_at')
                ->distinct()
                ->count('quiz_id');
            
            $badges = Badge::query()
                ->where('type', 'activity')
                ->where('is_active', true)
                ->get();

            $awarded = 0;

            foreach ($badges as $badge) {
                $criteria = $badge->criteria;

                if (! is_array($criteria) || empty($criteria)) {
                    continue;
                }

                $allCriteriaMet = collect($criteria)->every(
                    function ($criterion) use (
                        $materialCount,
                        $assignmentCount,
                        $quizCount
                    ): bool {
                        if (! is_array($criterion)) {
                            return false;
                        }

                        $requiredValue = (int) ($criterion['value'] ?? 0);

                        if ($requiredValue <= 0) {
                            return false;
                        }

                        return match ($criterion['key'] ?? null) {
                            'materials_completed' =>
                                $materialCount >= $requiredValue,

                            'assignments_submitted' =>
                                $assignmentCount >= $requiredValue,

                            'quizzes_completed' =>
                                $quizCount >= $requiredValue,

                            default => false,
                        };
                    }
                );

                if (! $allCriteriaMet) {
                    continue;
                }

                $userBadge = UserBadge::firstOrCreate(
                    [
                        'user_id' => $lockedUser->id,
                        'badge_id' => $badge->id,
                    ],
                    [
                        'earned_at' => now(),
                    ]
                );

                if ($userBadge->wasRecentlyCreated) {
                    $awarded++;
                }
            }

            return $awarded;
        });
    }


}