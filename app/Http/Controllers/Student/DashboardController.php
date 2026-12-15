<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Point;
use App\Models\Achievement;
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

        // Total Points.
        $totalPoints = Point::where('user_id', $user->id)
            ->value('total_points') ?? 0;

        // Achievement yang sudah diperoleh.
        $earnedAchievements = $user->userAchievements()
            ->with('achievement')
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->get();

        // Achievement yang belum diselesaikan.
        // Special, Challenge, dan Leaderboard belum ditampilkan
        // karena Special diberikan manual dan evaluator lainnya
        // belum diimplementasikan.
        $nextAchievements = Achievement::query()
            ->where('is_active', true)
            ->whereIn('type', [
                'activity',
                'point',
                'milestone',
            ])
            ->whereDoesntHave('userAchievements', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', 'completed');
            })
            ->with([
                'userAchievements' => function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                },
            ])
            ->orderBy('created_at')
            ->limit(4)
            ->get();

        // Data Gamification untuk Dashboard.
        $gamification = [
            'total_points' => (int) $totalPoints,

            'achievement_count' => $earnedAchievements->count(),

            'earned_achievements' => $earnedAchievements,

            'next_achievements' => $nextAchievements,
        ];

        return view('student.dashboard', compact(
            'courses',
            'summary',
            'gamification'
        ));
    }
}
