<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UserReward extends Model
{
    protected $fillable = [
        'user_id',
        'reward_id',
        'source_type',
        'source_id',
        'acquired_at',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'datetime',
        ];
    }

    /**
     * Pemilik Reward.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Item yang dimiliki.
     */
    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }

    /**
     * Sumber perolehan Reward.
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}