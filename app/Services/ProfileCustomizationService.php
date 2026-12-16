<?php

namespace App\Services;

use App\Models\Reward;
use App\Models\User;
use App\Models\UserProfileSetting;
use App\Models\UserReward;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileCustomizationService
{
    /**
     * Pemetaan slot profil dengan jenis Reward.
     */
    protected array $slots = [
        'avatar' => [
            'column' => 'equipped_avatar_id',
            'type' => 'avatar',
        ],
        'frame' => [
            'column' => 'equipped_frame_id',
            'type' => 'frame',
        ],
        'title' => [
            'column' => 'equipped_title_id',
            'type' => 'title',
        ],
        'decoration' => [
            'column' => 'equipped_decoration_id',
            'type' => 'decoration',
        ],
    ];

    /**
     * Memasang atau melepas Reward pada profil siswa.
     */
    public function equip(
        User $user,
        string $slot,
        ?int $rewardId
    ): UserProfileSetting {
        if (!isset($this->slots[$slot])) {
            throw ValidationException::withMessages([
                'slot' => 'Kategori Profile Customization tidak valid.',
            ]);
        }

        return DB::transaction(function () use (
            $user,
            $slot,
            $rewardId
        ) {
            $setting = UserProfileSetting::firstOrCreate(
                ['user_id' => $user->id]
            );

            $setting = UserProfileSetting::query()
                ->whereKey($setting->id)
                ->lockForUpdate()
                ->firstOrFail();

            $slotConfig = $this->slots[$slot];

            // Null berarti melepas item dari slot.
            if ($rewardId === null) {
                $setting->update([
                    $slotConfig['column'] => null,
                ]);

                return $setting->fresh();
            }

            // Pastikan Reward tersedia dan jenisnya sesuai.
            $reward = Reward::query()
                ->whereKey($rewardId)
                ->where('type', $slotConfig['type'])
                ->first();

            if (!$reward) {
                throw ValidationException::withMessages([
                    'reward_id' => 'Reward tidak ditemukan atau jenisnya tidak sesuai.',
                ]);
            }

            // Pastikan siswa memiliki Reward tersebut.
            $isOwned = UserReward::query()
                ->where('user_id', $user->id)
                ->where('reward_id', $reward->id)
                ->exists();

            if (!$isOwned) {
                throw ValidationException::withMessages([
                    'reward_id' => 'Anda belum memiliki Reward ini.',
                ]);
            }

            $setting->update([
                $slotConfig['column'] => $reward->id,
            ]);

            return $setting->fresh();
        });
    }

    /**
     * Mengambil pengaturan profil.
     */
    public function getSettings(User $user): UserProfileSetting
    {
        return UserProfileSetting::firstOrCreate([
            'user_id' => $user->id,
        ])->load([
            'avatar',
            'frame',
            'title',
            'decoration',
        ]);
    }

    /**
     * Mengambil seluruh Reward milik siswa berdasarkan kategori.
     */
    public function getOwnedRewards(
        User $user,
        string $type
    ) {
        if (!in_array($type, array_column($this->slots, 'type'), true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis Reward tidak valid.',
            ]);
        }

        return $user->rewards()
            ->where('type', $type)
            ->orderBy('name')
            ->get();
    }
}
