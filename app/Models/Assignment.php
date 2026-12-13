<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Course;
use App\Models\Submission;
use App\Models\PointLog;
use App\Models\Session;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'title',
        'description',
        'deadline',
    ];

    protected $casts = [
        'deadline' => 'datetime',
    ];
    
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function pointLogs()
    {
        return $this->morphMany(PointLog::class, 'source');
    }

    public function session()
    {
        return $this->belongsTo(Session::class);
    }
}
