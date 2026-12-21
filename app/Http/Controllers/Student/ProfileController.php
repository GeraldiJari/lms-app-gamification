<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CollectionSet;
use App\Models\UserReward;
use App\Services\ProfileCustomizationService;
use App\Services\CollectionSetCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index(
        Request $request,
        ProfileCustomizationService $customization,
        CollectionSetCompletionService $completionService
    ): View {
        $user = $request->user();

        $settings = $customization->getSettings($user);

        $rewards = [
            'avatar' => $customization->getOwnedRewards($user, 'avatar'),
            'frame' => $customization->getOwnedRewards($user, 'frame'),
            'title' => $customization->getOwnedRewards($user, 'title'),
            'decoration' => $customization->getOwnedRewards($user, 'decoration'),
        ];

        $tab = $request->query('tab', 'profile');

        if (! in_array($tab, [
            'profile',
            'collections',
            'history',
        ], true)) {
            $tab = 'profile';
        }

        $collections = collect();
        $selectedCollectionSet = null;
        $progress = null;
        $acquisitionHistory = null;

        if ($tab === 'collections') {
            $collectionQuery = CollectionSet::query()
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('starts_at')
                        ->orWhere('starts_at', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', now());
                });

            $collectionId = $request->query('collection');

            if ($collectionId !== null) {
                $selectedCollectionSet = (clone $collectionQuery)
                    ->with([
                        'items.reward.achievementRewards.achievement',
                        'completionRewards.reward',
                    ])
                    ->findOrFail($collectionId);

                $progress = $completionService->getProgress(
                    $user,
                    $selectedCollectionSet
                );
            } else {
                $collections = $collectionQuery
                    ->with([
                        'items.reward.achievementRewards.achievement',
                    ])
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(fn (CollectionSet $collectionSet) =>
                        $completionService->getProgress(
                            $user,
                            $collectionSet
                        )
                    );
            }
        }

        if ($tab === 'history') {
            $acquisitionHistory = UserReward::query()
                ->where('user_id', $user->id)
                ->with([
                    'reward',
                    'source',
                ])
                ->orderByDesc('acquired_at')
                ->orderByDesc('id')
                ->paginate(12)
                ->withQueryString();
        }

        return view('student.profile.index', compact(
            'user',
            'settings',
            'rewards',
            'tab',
            'collections',
            'selectedCollectionSet',
            'progress',
            'acquisitionHistory'
        ));
    }

    public function update(
        Request $request,
        ProfileCustomizationService $customization
    ): RedirectResponse {
        $validated = $request->validate([
            'slot' => [
                'required',
                'string',
                Rule::in([
                    'avatar',
                    'frame',
                    'title',
                    'decoration',
                ]),
            ],
            'reward_id' => [
                'nullable',
                'integer',
            ],
        ]);

        $customization->equip(
            $request->user(),
            $validated['slot'],
            $validated['reward_id'] ?? null
        );

        return back()->with(
            'success',
            'Pengaturan profil berhasil diperbarui.'
        );
    }
}
