<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use Illuminate\Support\Facades\Storage;

class SubmissionDownloadController extends Controller
{
    public function __invoke(Submission $submission)
    {
        $user = auth()->user();

        abort_unless(
            $user && in_array($user->role, ['admin', 'teacher'], true),
            403
        );

        $submission->loadMissing('assignment.session.course');

        $course = $submission->assignment?->session?->course;

        abort_unless($course, 404);

        if ($user->role === 'teacher') {
            abort_unless(
                (int) $course->teacher_id === (int) $user->id,
                403
            );
        }

        abort_unless($submission->file_path, 404);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        abort_unless(
            $disk->exists($submission->file_path),
            404,
            'File tugas tidak ditemukan.'
        );

        $filename = $submission->original_filename
            ?: basename($submission->file_path);

        return $disk->download($submission->file_path, $filename);
    }
}
