<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Quiz;
use App\Models\QuestionOption;
use App\Models\QuizAnswer;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'question_text',
        'type',
        'points',
    ];

    protected static function booted(): void
    {
        static::saved(function (Question $question) {
            $question->syncQuizAutoScoring();
        });

        static::deleted(function (Question $question) {
            $question->syncQuizAutoScoring();
        });
    }

    private function syncQuizAutoScoring(): void
    {
        $quiz = Quiz::find($this->quiz_id);

        if (!$quiz) {
            return;
        }

        $hasEssay = $quiz->questions()
            ->where('type', 'essay')
            ->exists();

        if ($hasEssay && $quiz->auto_scoring) {
            $quiz->updateQuietly([
                'auto_scoring' => false,
            ]);
        }
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }

    public function answers()
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
