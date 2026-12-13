<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Point;
use App\Models\Badge;
use App\Models\UserBadge;
use App\Services\LearningProgressService;

class DashboardController extends Controller
{
    public function index(LearningProgressService $progressService)
    {
        /** @var User $user */
        $user = auth()->user();

        $courses = $user->courses()
            ->with([
                'teacher',

                'sessions.materials.progress' => fn ($query) =>
                    $query->where('user_id', $user->id),

                'sessions.assignments.submissions' => fn ($query) =>
                    $query->where('user_id', $user->id),

                'sessions.quizzes.attempts' => fn ($query) =>
                    $query->where('user_id', $user->id),
            ])
            ->withCount('sessions')
            ->get();

        $summary = [
            'materials' => ['completed' => 0, 'total' => 0],
            'assignments' => ['completed' => 0, 'total' => 0],
            'quizzes' => ['completed' => 0, 'total' => 0],
        ];

        foreach ($courses as $course) {
            $progress = $progressService->calculate($course, $user);

            $course->learning_progress = $progress;

            foreach (['materials', 'assignments', 'quizzes'] as $type) {
                $summary[$type]['completed'] +=
                    $progress[$type]['completed'];

                $summary[$type]['total'] +=
                    $progress[$type]['total'];
            }
        }

        // Total poin siswa.
        $totalPoints = Point::where('user_id', $user->id)
            ->value('total_points') ?? 0;

        // Badge yang sudah diperoleh.
        $earnedBadges = $user->badges()
            ->withPivot('earned_at')
            ->orderByPivot('earned_at', 'desc')
            ->get();

        // Badge berikutnya yang belum diperoleh.
        $nextBadge = Badge::query()
            ->where('type', 'point')
            ->where('required_points', '>', $totalPoints)
            ->whereNotIn(
                'id',
                $earnedBadges->pluck('id')
            )
            ->orderBy('required_points')
            ->first();

        $gamification = [
            'total_points' => (int) $totalPoints,
            'earned_badges' => $earnedBadges,
            'badge_count' => $earnedBadges->count(),
            'next_badge' => $nextBadge,
        ];

        return view('student.dashboard', compact(
            'courses',
            'summary',
            'gamification'
        ));
    }
}
