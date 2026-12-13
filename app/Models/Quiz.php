<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\Session;

class Quiz extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Quiz $quiz) {
            if (!$quiz->auto_scoring) {
                return;
            }

            // Auto-scoring tidak boleh aktif jika ada soal essay.
            if (
                $quiz->exists &&
                $quiz->questions()->where('type', 'essay')->exists()
            ) {
                $quiz->auto_scoring = false;
                return;
            }

            // Auto-scoring aktif berarti hanya satu percobaan.
            $quiz->max_attempts = 1;
        });
    }

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'type',
        'time_limit',
        'deadline',
        'session_id',
        'auto_scoring',
        'max_attempts',
    ];

    protected $casts = [
        'auto_scoring' => 'boolean',
        'max_attempts' => 'integer',
        'deadline' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function session()
    {
        return $this->belongsTo(Session::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
