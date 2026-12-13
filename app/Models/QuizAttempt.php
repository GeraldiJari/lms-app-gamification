<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Quiz;
use App\Models\User;
use App\Models\QuizAnswer;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'user_id',
        'score',
        'started_at',
        'finished_at',
    ];
    
    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(QuizAnswer::class, 'attempt_id');
    }

    public function recalculateScore(): ?int
    {
        $quiz = $this->quiz()
            ->with('questions.options')
            ->firstOrFail();

        $questions = $quiz->questions;

        $answers = $this->answers()
            ->with('multipleOptions')
            ->get()
            ->keyBy('question_id');

        $hasEssay = $questions->contains('type', 'essay');

        // Quiz tanpa Essay dan automatic scoring nonaktif
        // tetap menunggu penilaian manual.
        if (!$hasEssay && !$quiz->auto_scoring) {
            $this->update(['score' => null]);

            return null;
        }

        $totalPoints = 0;
        $earnedPoints = 0;

        foreach ($questions as $question) {
            $points = max(0, (int) $question->points);

            $totalPoints += $points;

            $answer = $answers->get($question->id);

            if ($question->type === 'essay') {
                // Semua soal Essay harus sudah dinilai.
                if (!$answer || $answer->essay_score === null) {
                    $this->update(['score' => null]);

                    return null;
                }

                $earnedPoints += min(
                    $points,
                    max(0, (int) $answer->essay_score)
                );

                continue;
            }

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

            if ($question->type === 'multiple_choice') {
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

        $finalScore = $totalPoints > 0
            ? (int) round(($earnedPoints / $totalPoints) * 100)
            : 0;

        $this->update(['score' => $finalScore]);

        return $finalScore;
    }
}
