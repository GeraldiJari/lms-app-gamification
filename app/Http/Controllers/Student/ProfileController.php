<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\ProfileCustomizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index(
        ProfileCustomizationService $customization
    ): View {
        $user = auth()->user();

        $settings = $customization->getSettings($user);

        $rewards = [
            'avatar' => $customization->getOwnedRewards($user, 'avatar'),
            'frame' => $customization->getOwnedRewards($user, 'frame'),
            'title' => $customization->getOwnedRewards($user, 'title'),
            'decoration' => $customization->getOwnedRewards($user, 'decoration'),
        ];

        return view('student.profile.index', compact(
            'user',
            'settings',
            'rewards'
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
