<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use App\Models\Question;
use App\Models\QuizAnswer;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\Session;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\QuizAttempt;

class QuizController extends Controller
{
    private function authorizeSession(Course $course, Session $session): void
    {
        abort_unless(
            (int) $session->course_id === (int) $course->id,
            404
        );

        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            $user->enrolledCourses()
                ->whereKey($course->id)
                ->exists(),
            403
        );
    }

    private function authorizeQuiz(Course $course, Session $session, Quiz $quiz): void
    {
        $this->authorizeSession($course, $session);

        abort_unless(
            (int) $quiz->session_id === (int) $session->id,
            404
        );
    }

    public function index(Course $course, Session $session)
    {
        $this->authorizeSession($course, $session);

        $quizzes = $session->quizzes()
            ->withCount('questions')
            ->latest()
            ->get();

        return view(
            'student.quizzes.index',
            compact('course', 'session', 'quizzes')
        );
    }

    public function show(Course $course, Session $session, Quiz $quiz)
    {
        $this->authorizeSession($course, $session);

        // Pastikan kuis memang milik sesi pada URL.
        abort_unless(
            (int) $quiz->session_id === (int) $session->id,
            404
        );

        $quiz->loadCount('questions');

        $userAttempts = $quiz->attempts()
            ->where('user_id', Auth::id())
            ->count();

        $latestAttempt = $quiz->attempts()
            ->where('user_id', Auth::id())
            ->whereNotNull('finished_at')
            ->with(['answers.question'])
            ->latest('finished_at')
            ->first();

        $maxAttempts = $quiz->auto_scoring
            ? 1
            : max(1, (int) $quiz->max_attempts);

        $remainingAttempts = max(0, $maxAttempts - $userAttempts);

        $hasUnfinishedAttempt = $quiz->attempts()
            ->where('user_id', Auth::id())
            ->whereNull('finished_at')
            ->exists();

        $canStartAttempt = $hasUnfinishedAttempt || $remainingAttempts > 0;

        return view(
            'student.quizzes.show',
            compact('course', 'session', 'quiz', 'userAttempts', 'maxAttempts', 'remainingAttempts', 'hasUnfinishedAttempt', 'canStartAttempt', 'latestAttempt')
        );
    }

    public function start(Course $course, Session $session, Quiz $quiz)
    {
        $this->authorizeQuiz($course, $session, $quiz);

        if (
            $quiz->deadline &&
            Carbon::parse($quiz->deadline)->isPast()
        ) {
            return back()->with(
                'error',
                'Deadline kuis sudah berakhir.'
            );
        }

        if (!$quiz->questions()->exists()) {
            return back()->with(
                'error',
                'Kuis belum memiliki soal.'
            );
        }

        
        $userId = Auth::id();

        $attempt = DB::transaction(function () use ($quiz, $userId) {

            // Kunci baris quiz selama proses pembuatan attempt.
            $lockedQuiz = Quiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Cari attempt yang belum selesai.
            // Jika ada, siswa melanjutkan attempt tersebut.
            $attempt = $lockedQuiz->attempts()
                ->where('user_id', $userId)
                ->whereNull('finished_at')
                ->latest('id')
                ->first();

            if ($attempt) {
                return $attempt;
            }

            // Tentukan batas percobaan.
            $maxAttempts = $lockedQuiz->auto_scoring
                ? 1
                : max(1, (int) $lockedQuiz->max_attempts);

            // Hitung seluruh attempt, termasuk yang sudah selesai.
            $attemptCount = $lockedQuiz->attempts()
                ->where('user_id', $userId)
                ->count();

            // Tolak jika batas percobaan sudah tercapai.
            if ($attemptCount >= $maxAttempts) {
                return null;
            }

            // Buat attempt baru.
            return $lockedQuiz->attempts()->create([
                'user_id' => $userId,
                'started_at' => now(),
            ]);
        });

        if (!$attempt) {
            return back()->with(
                'error',
                'Batas percobaan kuis sudah tercapai.'
            );
        }

        return redirect()->route(
            'student.quizzes.attempt',
            [$course, $session, $quiz, $attempt]
        );
    }

    public function attempt(
        Course $course,
        Session $session,
        Quiz $quiz,
        QuizAttempt $attempt
    ) {
        $this->authorizeQuiz($course, $session, $quiz);

        abort_unless(
            (int) $attempt->quiz_id === (int) $quiz->id &&
            (int) $attempt->user_id === (int) Auth::id(),
            404
        );

        // Attempt yang sudah selesai tidak bisa dikerjakan kembali.
        if ($attempt->finished_at !== null) {
            return redirect()
                ->route('student.quizzes.show', [$course, $session, $quiz])
                ->with('error', 'Attempt kuis ini sudah selesai.');
        }

        // Periksa apakah waktu pengerjaan sudah habis.
        if ($this->isTimeExpired($quiz, $attempt)) {
            $this->finishAttempt($attempt);

            return redirect()
                ->route('student.quizzes.show', [$course, $session, $quiz])
                ->with('error', 'Waktu pengerjaan kuis telah habis.');
        }

        $questions = $quiz->questions()
            ->with([
                'options' => function ($query) {
                    // Jangan kirim kunci jawaban ke browser siswa.
                    $query->select(
                        'id',
                        'question_id',
                        'option_text'
                    );
                }
            ])
            ->orderBy('id')
            ->get();

        // Ambil jawaban yang sudah ada untuk attempt ini.
        $answers = $attempt->answers()
        ->with(['selectedOption', 'multipleOptions'])
        ->get()
        ->keyBy('question_id');

        $remainingSeconds = null;

        if ($quiz->time_limit && $attempt->started_at) {
            $expiresAt = $attempt->started_at->copy()
                ->addMinutes((int) $quiz->time_limit);

            $remainingSeconds = max(
                0,
                now()->diffInSeconds($expiresAt, false)
            );
        }

        return view(
            'student.quizzes.attempt',
            compact(
                'course',
                'session',
                'quiz',
                'attempt',
                'questions',
                'answers',
                'remainingSeconds'
            )
        );
    }

    public function saveAnswers(
        Request $request,
        Course $course,
        Session $session,
        Quiz $quiz,
        QuizAttempt $attempt
    ) {
        $this->authorizeQuiz($course, $session, $quiz);

        // Pastikan attempt milik siswa dan kuis yang benar.
        abort_unless(
            (int) $attempt->quiz_id === (int) $quiz->id &&
            (int) $attempt->user_id === (int) Auth::id(),
            404
        );

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
        ]);

        $answers = $validated['answers'] ?? [];

        // Attempt yang sudah selesai tidak boleh diubah.
        if ($attempt->finished_at !== null) {
            abort(403, 'Attempt kuis sudah selesai.');
        }

        // Simpan jawaban ke database. Saat waktu habis, jawaban terakhir tetap disimpan, tetapi attempt akan ditandai selesai.
        $this->persistAnswers($answers, $quiz, $attempt);

        if ($this->isTimeExpired($quiz, $attempt)) {
            $this->finishAttempt($attempt);

            return redirect()
                ->route('student.quizzes.show', [$course, $session, $quiz])
                ->with('error', 'Waktu pengerjaan telah habis. Jawaban tidak dapat diubah lagi.');
        }

        return back()->with(
            'success',
            'Jawaban berhasil disimpan.'
        );
    }

    private function persistAnswers(array $answers, Quiz $quiz, QuizAttempt $attempt): void
    {
        DB::transaction(function () use ($answers, $quiz, $attempt) {
            foreach ($answers as $questionId => $value) {
                $question = Question::where('quiz_id', $quiz->id)
                    ->findOrFail($questionId);

                $answer = QuizAnswer::firstOrNew([
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                ]);

                if ($question->type === 'single_choice') {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $option = $question->options()
                        ->whereKey($value)
                        ->firstOrFail();

                    $answer->selected_option_id = $option->id;
                    $answer->answer_text = null;
                    $answer->save();

                    $answer->multipleOptions()->sync([]);
                } elseif ($question->type === 'multiple_choice') {
                    if (!is_array($value)) {
                        abort(422, 'Format jawaban multiple choice tidak valid.');
                    }

                    $optionIds = array_values(array_unique(
                        array_filter($value, fn ($id) => $id !== null && $id !== '')
                    ));

                    $validCount = $question->options()
                        ->whereIn('id', $optionIds)
                        ->count();

                    abort_unless(
                        $validCount === count($optionIds),
                        422,
                        'Pilihan jawaban tidak valid.'
                    );

                    $answer->selected_option_id = null;
                    $answer->answer_text = null;
                    $answer->save();

                    $answer->multipleOptions()->sync($optionIds);
                } elseif ($question->type === 'essay') {
                    abort_unless(
                        is_string($value),
                        422,
                        'Format jawaban esai tidak valid.'
                    );

                    $answer->selected_option_id = null;
                    $answer->answer_text = $value;
                    $answer->save();

                    $answer->multipleOptions()->sync([]);
                }
            }
        });
    }

    private function calculateScore(QuizAttempt $attempt): int
    {
        $questions = $attempt->quiz->questions()
            ->with('options')
            ->get();

        $answers = $attempt->answers()
            ->with('multipleOptions')
            ->get()
            ->keyBy('question_id');

        $totalPoints = 0;
        $earnedPoints = 0;

        foreach ($questions as $question) {
            $points = max(0, (int) $question->points);

            $totalPoints += $points;

            $answer = $answers->get($question->id);

            if (!$answer) {
                continue;
            }

            if ($question->type === 'single_choice') {
                $correctOption = $question->options
                    ->firstWhere('is_correct', true);

                if (
                    $correctOption &&
                    (int) $answer->selected_option_id === (int) $correctOption->id
                ) {
                    $earnedPoints += $points;
                }
            }

            elseif ($question->type === 'multiple_choice') {
                $correctIds = $question->options
                    ->where('is_correct', true)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                $selectedIds = $answer->multipleOptions
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                if (
                    count($correctIds) > 0 &&
                    $correctIds === $selectedIds
                ) {
                    $earnedPoints += $points;
                }
            }
        }

        if ($totalPoints <= 0) {
            return 0;
        }

        return (int) round(
            ($earnedPoints / $totalPoints) * 100
        );
    }
    
    
    private function finishAttempt(QuizAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            $lockedAttempt = QuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAttempt->finished_at !== null) {
                return;
            }

            $quiz = Quiz::with('questions')
                ->findOrFail($lockedAttempt->quiz_id);

            // Pastikan semua soal Essay memiliki record jawaban,
            // termasuk soal yang tidak dijawab siswa.
            foreach ($quiz->questions->where('type', 'essay') as $question) {
                QuizAnswer::firstOrCreate(
                    [
                        'attempt_id' => $lockedAttempt->id,
                        'question_id' => $question->id,
                    ],
                    [
                        'answer_text' => null,
                    ]
                );
            }

            $lockedAttempt->update([
                'finished_at' => now(),
            ]);

            // Quiz pilihan ganda otomatis maupun Quiz yang
            // mengandung Essay menggunakan kalkulasi terpusat.
            if (
                $quiz->auto_scoring ||
                $quiz->questions->contains('type', 'essay')
            ) {
                $lockedAttempt->recalculateScore();
            } else {
                $lockedAttempt->update([
                    'score' => null,
                ]);
            }

            // Reward diberikan setelah attempt berhasil diselesaikan.
            $user = User::findOrFail($lockedAttempt->user_id);

            $gamification = app(\App\Services\GamificationService::class);

            // Berikan poin setelah attempt selesai.
            $gamification->awardActivityPoints(
                $user,
                $quiz,
                'quiz_completed',
                'Menyelesaikan kuis: ' . $quiz->title
            );

            // Periksa kriteria Activity Badge.
            $gamification->syncActivityBadges($user);
            
        });
    }


    private function isTimeExpired(Quiz $quiz, QuizAttempt $attempt): bool
    {
        if (!$quiz->time_limit || !$attempt->started_at) {
            return false;
        }

        $expiresAt = $attempt->started_at->copy()
            ->addMinutes((int) $quiz->time_limit);

        return now()->greaterThanOrEqualTo($expiresAt);
    }

    public function finish(
        Request $request,
        Course $course,
        Session $session,
        Quiz $quiz,
        QuizAttempt $attempt
    ) {
        $this->authorizeQuiz($course, $session, $quiz);

        abort_unless(
            (int) $attempt->quiz_id === (int) $quiz->id &&
            (int) $attempt->user_id === (int) Auth::id(),
            404
        );

        if ($attempt->finished_at !== null) {
            return redirect()
                ->route('student.quizzes.show', [$course, $session, $quiz])
                ->with('error', 'Attempt kuis sudah selesai.');
        }

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
        ]);

        $answers = $validated['answers'] ?? [];

        // Simpan jawaban terakhir yang dikirim browser.
        $this->persistAnswers($answers, $quiz, $attempt);

        // Tutup attempt setelah jawaban tersimpan.
        $this->finishAttempt($attempt);

        return redirect()
            ->route('student.quizzes.show', [$course, $session, $quiz])
            ->with('success', 'Pengerjaan kuis telah selesai. Jawaban berhasil disimpan.');
    }

}


