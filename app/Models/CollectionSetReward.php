<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionSetReward extends Model
{
    protected $fillable = [
        'collection_set_id',
        'reward_id',
        'type',
        'reward_data',
    ];

    protected function casts(): array
    {
        return [
            'reward_data' => 'array',
        ];
    }

    public function collectionSet(): BelongsTo
    {
        return $this->belongsTo(CollectionSet::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }
}
