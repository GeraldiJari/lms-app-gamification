<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Session;
use App\Models\Material;

class MaterialController extends Controller
{
    //
    public function index(Course $course, Session $session)
    {
        abort_unless(
            $session->course_id === $course->id,
            404
        );

        $session->load('materials');

        return view('student.materials.index', [
            'course' => $course,
            'session' => $session,
        ]);
    }


    public function show(
        Course $course,
        Session $session,
        Material $material
    ) {
        abort_unless(
            $session->course_id === $course->id,
            404
        );

        abort_unless(
            $material->session_id === $session->id,
            404
        );

        $materials = $session->materials()
            ->orderBy('id')
            ->get();

        $currentIndex = $materials->search(
            fn ($item) => $item->id === $material->id
        );

        $previousMaterial = $currentIndex > 0
            ? $materials[$currentIndex - 1]
            : null;

        $nextMaterial = $currentIndex < $materials->count() - 1
            ? $materials[$currentIndex + 1]
            : null;

        return view('student.materials.show', [
            'course' => $course,
            'session' => $session,
            'material' => $material,
            'previousMaterial' => $previousMaterial,
            'nextMaterial' => $nextMaterial,
        ]);
    }


public function complete(
    Course $course,
    Session $session,
    Material $material
) {
    abort_unless(
        (int) $session->course_id === (int) $course->id,
        404
    );

    abort_unless(
        (int) $material->session_id === (int) $session->id,
        404
    );

    $user = auth()->user();

    $progress = \App\Models\MaterialProgress::firstOrNew([
        'user_id' => $user->id,
        'material_id' => $material->id,
    ]);

    $isFirstCompletion = $progress->completed_at === null;

    $progress->completed_at = now();
    $progress->save();

    if ($isFirstCompletion) {
        app(\App\Services\GamificationService::class)
            ->awardActivityPoints(
                $user,
                $material,
                'material_completed',
                'Menyelesaikan materi: ' . $material->title
            );

        $gamification = app(\App\Services\GamificationService::class);
        $gamification->syncActivityBadges($user);
    }

    return back()->with('success', 'Materi berhasil diselesaikan.');
}


    public function uncomplete(
        Course $course,
        Session $session,
        Material $material
    ) {
        abort_unless(
            $session->course_id === $course->id,
            404
        );

        abort_unless(
            $material->session_id === $session->id,
            404
        );

        \App\Models\MaterialProgress::where('user_id', auth()->id())
            ->where('material_id', $material->id)
            ->update([
                'completed_at' => null,
            ]);

        return back();
    }
}