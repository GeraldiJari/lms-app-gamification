<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\AchievementReward;

class Reward extends Model
{
    protected $fillable = [
        'name',
        'description',
        'type',
        'image_path',
        'metadata',
        'rarity',
        'is_active',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Seluruh kepemilikan Reward.
     */
    public function userRewards(): HasMany
    {
        return $this->hasMany(UserReward::class);
    }

    /**
     * User yang memiliki Reward ini.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_rewards')
            ->withPivot(['id', 'source_type', 'source_id', 'acquired_at'])
            ->withTimestamps();
    }

    /**
     * Collection Set yang menggunakan Reward ini.
     */
    public function collectionSetItems(): HasMany
    {
        return $this->hasMany(CollectionSetItem::class);
    }

    /**
     * Collection Sets tempat Reward ini menjadi anggota.
     */
    public function collectionSets(): BelongsToMany
    {
        return $this->belongsToMany(
            CollectionSet::class,
            'collection_set_items'
        )
            ->withPivot(['id', 'sort_order'])
            ->withTimestamps();
    }

    /**
     * Collection Set yang memberikan Reward ini sebagai hadiah.
     */
    public function collectionSetRewards(): HasMany
    {
        return $this->hasMany(CollectionSetReward::class);
    }

    public function achievementRewards(): HasMany
    {
        return $this->hasMany(AchievementReward::class);
    }
}