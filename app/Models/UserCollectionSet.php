<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCollectionSet extends Model
{
    protected $fillable = [
        'user_id',
        'collection_set_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collectionSet(): BelongsTo
    {
        return $this->belongsTo(CollectionSet::class);
    }
}
