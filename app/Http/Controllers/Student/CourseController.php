<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\LearningProgressService;
use Illuminate\Http\Request;

class CourseController extends Controller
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

        foreach ($courses as $course) {
            $course->learning_progress = $progressService
                ->calculate($course, $user);
        }

        return view('student.courses.index', compact('courses'));
    }

    public function show(
        Course $course,
        LearningProgressService $progressService
    ) {
        /** @var User $user */
        $user = auth()->user();

        if (! $user->courses()->whereKey($course->id)->exists()) {
            return redirect()
                ->route('student.courses')
                ->with('error', 'Anda tidak memiliki akses ke course tersebut.');
        }

        $course->load([
            'sessions.materials.progress' => fn ($query) =>
                $query->where('user_id', $user->id),

            'sessions.assignments.submissions' => fn ($query) =>
                $query->where('user_id', $user->id),

            'sessions.quizzes.attempts' => fn ($query) =>
                $query->where('user_id', $user->id),
        ]);

        $progress = $progressService->calculate($course, $user);

        $completedMaterialIds = $course->sessions
            ->flatMap(fn ($session) => $session->materials)
            ->filter(fn ($material) =>
                $material->progress->contains(
                    fn ($item) => $item->completed_at !== null
                )
            )
            ->pluck('id')
            ->flip();

        return view('student.courses.show', compact(
            'course',
            'progress',
            'completedMaterialIds'
        ));
    }

    public function join(Request $request)
    {
        $request->validate([
            'join_code' => ['required', 'string', 'max:12'],
        ]);

        $user = $request->user();

        if ($user->role !== 'student') {
            abort(403, 'Hanya siswa yang dapat bergabung ke kelas.');
        }

        $code = strtoupper(trim($request->input('join_code')));

        $course = Course::where('join_code', $code)->first();

        if (! $course) {
            return back()
                ->withInput()
                ->with('error', 'Kode kelas tidak valid.');
        }

        $user->courses()->syncWithoutDetaching([$course->id]);

        return redirect()
            ->route('student.courses')
            ->with('success', 'Berhasil bergabung ke kelas ' . $course->name . '!');
    }
}
