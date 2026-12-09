<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordSetupController extends Controller
{
    public function show(User $user): View
    {
        return view('auth.password-setup', compact('user'));
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $user->forceFill(['password' => $data['password']])->save();

        return redirect()->route('login')
            ->with('status', 'Kata sandi berhasil dibuat. Silakan masuk.');
    }
}
