<?php

namespace App\Services;

use App\Models\CollectionSet;
use App\Models\Reward;
use App\Models\User;
use App\Models\UserCollectionSet;
use App\Models\UserReward;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectionSetCompletionService
{
    public function __construct(
        protected GamificationService $gamificationService
    ) {}

    /**
     * Menghitung progres sebuah Collection Set untuk mahasiswa.
     */
    public function getProgress(
        User $user,
        CollectionSet $collectionSet
    ): array {
        $items = $collectionSet->items()
            ->with('reward')
            ->get();

        $totalItems = $items->count();

        $ownedRewardIds = $totalItems > 0
            ? $user->userRewards()
                ->whereIn('reward_id', $items->pluck('reward_id'))
                ->pluck('reward_id')
                ->all()
            : [];

        $ownedIds = collect($ownedRewardIds);

        $ownedItems = $items->filter(
            fn ($item) => $ownedIds->contains($item->reward_id)
        );

        $completed = UserCollectionSet::query()
            ->where('user_id', $user->id)
            ->where('collection_set_id', $collectionSet->id)
            ->exists();

        return [
            'collection_set' => $collectionSet,
            'items' => $items,
            'owned_items' => $ownedItems,
            'total_items' => $totalItems,
            'owned_count' => $ownedItems->count(),
            'remaining_count' => max(
                0,
                $totalItems - $ownedItems->count()
            ),
            'percentage' => $totalItems > 0
                ? (int) round(
                    ($ownedItems->count() / $totalItems) * 100
                )
                : 0,
            'is_completed' => $completed,
            'is_completeable' => $totalItems > 0
                && $ownedItems->count() === $totalItems
                && ! $completed,
        ];
    }

    /**
     * Memeriksa Collection Set yang berkaitan dengan Reward
     * yang baru diperoleh mahasiswa.
     *
     * Mengembalikan jumlah Collection Set yang baru diselesaikan.
     */
    public function syncForUser(
        User $user,
        ?int $rewardId = null
    ): int {
        $query = CollectionSet::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });

        if ($rewardId !== null) {
            $query->whereHas('items', function ($query) use ($rewardId) {
                $query->where('reward_id', $rewardId);
            });
        }

        $completedCount = 0;

        foreach ($query->get() as $collectionSet) {
            if ($this->completeIfEligible($user, $collectionSet)) {
                $completedCount++;
            }
        }

        return $completedCount;
    }

    /**
     * Menyelesaikan Collection Set jika semua item telah dimiliki.
     */
    public function completeIfEligible(
        User $user,
        CollectionSet $collectionSet
    ): bool {
        return DB::transaction(function () use ($user, $collectionSet) {

            // Kunci user untuk mencegah proses completion bersamaan.
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedSet = CollectionSet::query()
                ->whereKey($collectionSet->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedSet->is_active) {
                return false;
            }

            if (
                $lockedSet->starts_at !== null
                && $lockedSet->starts_at->isFuture()
            ) {
                return false;
            }

            if (
                $lockedSet->ends_at !== null
                && $lockedSet->ends_at->isPast()
            ) {
                return false;
            }

            // Collection Set hanya bisa diselesaikan satu kali.
            $alreadyCompleted = UserCollectionSet::query()
                ->where('user_id', $lockedUser->id)
                ->where('collection_set_id', $lockedSet->id)
                ->exists();

            if ($alreadyCompleted) {
                return false;
            }

            $itemRewardIds = $lockedSet->items()
                ->pluck('reward_id');

            // Collection kosong tidak boleh diselesaikan.
            if ($itemRewardIds->isEmpty()) {
                return false;
            }

            $ownedCount = $lockedUser->userRewards()
                ->whereIn('reward_id', $itemRewardIds)
                ->count();

            if ($ownedCount !== $itemRewardIds->unique()->count()) {
                return false;
            }

            // Catat penyelesaian sebelum mendistribusikan hadiah.
            $completion = UserCollectionSet::create([
                'user_id' => $lockedUser->id,
                'collection_set_id' => $lockedSet->id,
                'completed_at' => now(),
            ]);

            $this->distributeCompletionRewards(
                $lockedUser,
                $completion,
                $lockedSet
            );

            return true;
        });
    }

    /**
     * Distribusi seluruh hadiah penyelesaian.
     */
    protected function distributeCompletionRewards(
        User $user,
        UserCollectionSet $completion,
        CollectionSet $collectionSet
    ): void {
        $rewards = $collectionSet->completionRewards()
            ->with('reward')
            ->get();

        foreach ($rewards as $completionReward) {

            if ($completionReward->type === 'points') {
                $amount = (int) data_get(
                    $completionReward->reward_data,
                    'amount',
                    0
                );

                if ($amount <= 0) {
                    continue;
                }

                $this->gamificationService->awardPoints(
                    $user,
                    $completion,
                    $amount,
                    "Completion Reward: {$collectionSet->name}",
                    "collection_set_reward_{$completionReward->id}"
                );

                continue;
            }

            if ($completionReward->type === 'item') {
                $this->distributeItem(
                    $user,
                    $completion,
                    $completionReward->reward
                );
            }
        }
    }

    /**
     * Memberikan item sebagai Completion Reward.
     */
    protected function distributeItem(
        User $user,
        UserCollectionSet $completion,
        ?Reward $reward
    ): void {
        if (! $reward) {
            return;
        }

        $userReward = UserReward::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'reward_id' => $reward->id,
            ],
            [
                'acquired_at' => now(),
            ]
        );

        // Jika item sudah dimiliki, jangan membuat kepemilikan baru.
        if (! $userReward->wasRecentlyCreated) {
            return;
        }

        // Catat sumber item sebagai penyelesaian Collection Set.
        $userReward->source()->associate($completion);
        $userReward->save();
    }
}
