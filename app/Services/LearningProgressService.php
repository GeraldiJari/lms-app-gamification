<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;

class LearningProgressService
{
    public function calculate(Course $course, User $user): array
    {
        $materials = $course->sessions
            ->flatMap(fn ($session) => $session->materials);

        $assignments = $course->sessions
            ->flatMap(fn ($session) => $session->assignments);

        $quizzes = $course->sessions
            ->flatMap(fn ($session) => $session->quizzes);

        $completedMaterials = $materials
            ->filter(fn ($material) =>
                $material->progress->contains(
                    fn ($progress) =>
                        (int) $progress->user_id === (int) $user->id
                        && $progress->completed_at !== null
                )
            )
            ->count();

        $submittedAssignments = $assignments
            ->filter(fn ($assignment) =>
                $assignment->submissions->contains(
                    fn ($submission) =>
                        (int) $submission->user_id === (int) $user->id
                        && $submission->submitted_at !== null
                )
            )
            ->count();

        $completedQuizzes = $quizzes
            ->filter(fn ($quiz) =>
                $quiz->attempts->contains(
                    fn ($attempt) =>
                        (int) $attempt->user_id === (int) $user->id
                        && $attempt->finished_at !== null
                )
            )
            ->count();

        $totalMaterials = $materials->count();
        $totalAssignments = $assignments->count();
        $totalQuizzes = $quizzes->count();

        $totalActivities = $totalMaterials
            + $totalAssignments
            + $totalQuizzes;

        $completedActivities = $completedMaterials
            + $submittedAssignments
            + $completedQuizzes;

        $percentage = $totalActivities > 0
            ? (int) round(
                ($completedActivities / $totalActivities) * 100
            )
            : 0;

        return [
            'percentage' => $percentage,

            'completed' => $completedActivities,
            'total' => $totalActivities,

            'materials' => [
                'completed' => $completedMaterials,
                'total' => $totalMaterials,
            ],

            'assignments' => [
                'completed' => $submittedAssignments,
                'total' => $totalAssignments,
            ],

            'quizzes' => [
                'completed' => $completedQuizzes,
                'total' => $totalQuizzes,
            ],
        ];
    }
}
