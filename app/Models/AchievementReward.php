<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AchievementReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'achievement_id',
        'reward_id',
        'type',
        'reward_data',
    ];

    protected $casts = [
        'reward_data' => 'array',
    ];

    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }
}