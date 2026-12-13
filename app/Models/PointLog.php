<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class PointLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'source_id',
        'source_type',
        'points',
        'description',
        'rule_key',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function source()
    {
        return $this->morphTo();
    }
}
