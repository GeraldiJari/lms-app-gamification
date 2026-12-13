<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class TeacherRegistrationController extends Controller
{
    private function authorizeTeacherManagement(): void
    {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'teacher'], true),
            403
        );
    }

    public function create(): View
    {
        $this->authorizeTeacherManagement();

        return view('auth.register-teacher');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeTeacherManagement();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        User::create([
            'name' => $validated['name'],
            'nis' => null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'teacher',
        ]);

        return redirect()
            ->route('register.teacher')
            ->with('status', 'Akun guru berhasil dibuat.');
    }
}