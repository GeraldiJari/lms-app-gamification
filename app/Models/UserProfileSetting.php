<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfileSetting extends Model
{
    protected $fillable = [
        'user_id',
        'equipped_avatar_id',
        'equipped_frame_id',
        'equipped_title_id',
        'equipped_decoration_id',
    ];

    /**
     * Pemilik pengaturan profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(
            Reward::class,
            'equipped_avatar_id'
        );
    }

    public function frame(): BelongsTo
    {
        return $this->belongsTo(
            Reward::class,
            'equipped_frame_id'
        );
    }

    public function title(): BelongsTo
    {
        return $this->belongsTo(
            Reward::class,
            'equipped_title_id'
        );
    }

    public function decoration(): BelongsTo
    {
        return $this->belongsTo(
            Reward::class,
            'equipped_decoration_id'
        );
    }
}