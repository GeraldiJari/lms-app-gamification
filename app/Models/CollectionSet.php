<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CollectionSet extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image_path',
        'rarity',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * Daftar item dalam Collection Set.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CollectionSetItem::class)
            ->orderBy('sort_order');
    }

    /**
     * Reward yang menjadi anggota Collection Set.
     */
    public function rewards(): BelongsToMany
    {
        return $this->belongsToMany(
            Reward::class,
            'collection_set_items'
        )
            ->withPivot(['id', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Hadiah penyelesaian Collection Set.
     */
    public function completionRewards(): HasMany
    {
        return $this->hasMany(CollectionSetReward::class);
    }

    /**
     * Catatan penyelesaian oleh siswa.
     */
    public function userCompletions(): HasMany
    {
        return $this->hasMany(UserCollectionSet::class);
    }

    /**
     * Siswa yang telah menyelesaikan Collection Set.
     */
    public function completedUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'user_collection_sets'
        )
            ->withPivot(['id', 'completed_at'])
            ->withTimestamps();
    }
}
