<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\QuizAttempt;
use App\Models\Question;
use App\Models\QuestionOption;

class QuizAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'attempt_id',
        'question_id',
        'selected_option_id',
        'answer_text',
        'essay_score',
        'essay_feedback',
    ];

    protected $casts = [
        'essay_score' => 'integer',
    ];

    public function attempt()
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function selectedOption()
    {
        return $this->belongsTo(QuestionOption::class, 'selected_option_id');
    }

    public function multipleOptions()
    {
        return $this->belongsToMany(
            QuestionOption::class,
            'quiz_answer_options',
            'quiz_answer_id',
            'question_option_id'
        )->withTimestamps();
    }
}
