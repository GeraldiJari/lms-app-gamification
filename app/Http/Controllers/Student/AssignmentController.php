<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Submission;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Session;

class AssignmentController extends Controller
{
    public function show(
        Course $course,
        Session $session,
        Assignment $assignment
    ) {
        abort_unless(
            (int) $session->course_id === (int) $course->id,
            404
        );

        abort_unless(
            (int) $assignment->session_id === (int) $session->id,
            404
        );

        /** @var \App\Models\User $user */
        $user = auth()->user();

        if (! $user->courses()->whereKey($course->id)->exists()) {
            abort(403, 'Anda tidak memiliki akses ke course ini.');
        }

        $submission = Submission::where('assignment_id', $assignment->id)
        ->where('user_id', $user->id)
        ->first();

        $now = now();
        $deadline = $assignment->deadline;

        if (! $submission) {
            $status = $deadline && $now->greaterThan($deadline)
                ? 'Terlambat'
                : 'Belum dikumpulkan';
        } elseif ($submission->score !== null) {
            $status = $deadline &&
                $submission->submitted_at &&
                $submission->submitted_at->greaterThan($deadline)
                    ? 'Dinilai — terlambat'
                    : 'Dinilai';
        } else {
            $status = $deadline &&
                $submission->submitted_at &&
                $submission->submitted_at->greaterThan($deadline)
                    ? 'Dikumpulkan terlambat'
                    : 'Dikumpulkan';
        }

        return view('student.assignments.show', [
            'course' => $course,
            'session' => $session,
            'assignment' => $assignment,
            'submission' => $submission,
            'status' => $status,
        ]);
    }
    
    public function store(
        Request $request,
        Course $course,
        Session $session,
        Assignment $assignment
    ) {
        $user = $request->user();

        // Validasi relasi course, session, dan assignment.
        abort_unless(
            (int) $session->course_id === (int) $course->id,
            404
        );

        abort_unless(
            (int) $assignment->session_id === (int) $session->id,
            404
        );

        // Validasi bahwa user memiliki akses ke course ini.
        abort_unless(
            $user->courses()->whereKey($course->id)->exists(),
            403,
            'Anda tidak memiliki akses ke course ini.'
        );

        // Ambil submission atau buat baru jika belum ada.
        $submission = Submission::firstOrNew([
            'assignment_id' => $assignment->id,
            'user_id' => $user->id,
        ]);

        $isReplacing = $submission->exists;
        $oldFilePath = $submission->file_path;

        $isFirstSubmission = ! $submission->exists || $submission->submitted_at === null;

        // Cegah penggantian file setelah deadline.
        // $deadline = $assignment->deadline
        //     ? \Carbon\Carbon::parse($assignment->deadline)
        //     : null;
        $deadline = $assignment->deadline;

        if (
            $isReplacing &&
            $deadline &&
            now()->greaterThan($deadline)
        ) {
            return back()->withErrors([
                'file' => 'File tidak dapat diganti karena deadline telah lewat.',
            ]);
        }

        // Validasi file.
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,zip',
                'max:10240',
            ],
        ], [
            'file.required' => 'Silakan pilih file tugas terlebih dahulu.',
            'file.file' => 'File yang dikirim tidak valid.',
            'file.mimes' => 'Format file harus PDF, DOC, DOCX, atau ZIP.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        // Simpan file baru dengan nama acak.
        $file = $validated['file'];

        $newFilePath = $file->store('assignments', 'public');

        if (! $newFilePath) {
            return back()->withErrors([
                'file' => 'File gagal disimpan. Silakan coba kembali.',
            ]);
        }

        // Simpan informasi submission.
        $submission->file_path = $newFilePath;
        $submission->original_filename = $file->getClientOriginalName();
        $submission->submitted_at = now();

        // Nilai lama tidak berlaku untuk file yang baru.
        if ($isReplacing) {
            $submission->score = null;
        }

        try {
            $submission->save();
        } catch (\Throwable $exception) {
            // Bersihkan file baru jika penyimpanan database gagal.
            Storage::disk('public')->delete($newFilePath);

            throw $exception;
        }

        if ($isFirstSubmission) {
            $gamification = app(\App\Services\GamificationService::class);

            // Berikan poin untuk pengumpulan pertama.
            $gamification->awardActivityPoints(
                $user,
                $assignment,
                'assignment_submitted',
                'Mengumpulkan tugas: ' . $assignment->title
            );

            // Periksa apakah ada Activity Badge yang memenuhi kriteria.
            $gamification->syncActivityBadges($user);
        }

        // Hapus file lama hanya setelah data berhasil disimpan.
        if ($oldFilePath && $oldFilePath !== $newFilePath) {
            Storage::disk('public')->delete($oldFilePath);
        }

        // Kembali ke halaman detail tugas.
        return redirect()
            ->route('student.assignments.show', [
                'course' => $course,
                'session' => $session,
                'assignment' => $assignment,
            ])
            ->with('success', 'Tugas berhasil dikumpulkan.');
    }


}
