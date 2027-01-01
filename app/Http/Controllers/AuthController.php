<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => ['required', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'max:72',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung minimal satu huruf.',
            'password.numbers' => 'Kata sandi harus mengandung minimal satu angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);
        $request->merge(['email' => mb_strtolower($data['email'])]);
        $data['email'] = $request->validate(['email' => ['unique:users']])['email'];

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Kata sandi maksimal 72 byte.']);
        }

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $data['email'] = mb_strtolower($data['email']);

        if (strlen($data['password']) > 72 || ! Auth::attempt($data + ['active' => true])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('reports.index');
    }
}