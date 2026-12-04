<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GoogleOAuth;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthController extends Controller
{
    private const SESSION_KEY = 'google_oauth';

    public function redirect(Request $request, GoogleOAuth $google): RedirectResponse
    {
        return $this->start($request, $google, null);
    }

    public function link(Request $request, GoogleOAuth $google): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);
        abort_if($request->user()->google_sub !== null, 409);
        $request->validate(['password' => ['required', 'string', 'max:72', 'current_password']]);

        return $this->start($request, $google, $request->user()->id);
    }

    public function callback(Request $request, GoogleOAuth $google): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);
        $flow = $request->session()->get(self::SESSION_KEY);
        $state = $request->query('state');
        if (! $flow || ! is_string($state) || ! hash_equals($flow['state'], $state)) {
            return $this->failed($request, 'Sesi masuk Google tidak valid. Mulai lagi dari YourBarang.');
        }

        $request->session()->forget(self::SESSION_KEY);
        if ($flow['expires_at'] <= now()->timestamp || $flow['user_id'] !== $request->user()?->id) {
            return $this->failed($request, 'Sesi masuk Google sudah berakhir. Coba lagi.');
        }

        $code = $request->query('code');
        if ($request->query('error') !== null || ! is_string($code) || $code === '' || strlen($code) > 2048) {
            return $this->failed($request, 'Masuk dengan Google dibatalkan atau tidak dapat dilanjutkan.');
        }

        try {
            $profile = $google->profile($code, $flow['verifier']);
        } catch (ConnectionException|RuntimeException) {
            return $this->failed($request, 'Google sementara tidak dapat dihubungi. Coba lagi.');
        }

        $subject = $profile['sub'] ?? null;
        $email = $profile['email'] ?? null;
        if (! is_string($subject) || ! preg_match('/^[\x21-\x7E]{1,255}$/D', $subject)
            || ! is_string($email) || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($profile['email_verified'] ?? null) !== true) {
            return $this->failed($request, 'Gunakan akun Google dengan email yang sudah diverifikasi.');
        }
        $email = mb_strtolower($email);

        if ($request->user()) {
            return $this->connect($request, $subject, $email);
        }

        $user = User::where('google_sub', $subject)->first();
        if (! $user && ! User::where('email', $email)->exists()) {
            $name = is_string($profile['name'] ?? null) ? trim($profile['name']) : '';
            try {
                $user = (new User([
                    'name' => mb_substr($name ?: 'Pengguna Google', 0, 60),
                    'email' => $email,
                    'password' => Str::random(64),
                ]))->forceFill(['google_sub' => $subject, 'email_verified_at' => now()]);
                $user->save();
            } catch (UniqueConstraintViolationException) {
                $user = User::where('google_sub', $subject)->first();
            }
        }

        if (! $user) {
            return $this->failed($request, 'Email ini sudah terdaftar. Masuk dengan kata sandi, lalu hubungkan Google di Aktivitas Saya.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function start(Request $request, GoogleOAuth $google, ?int $userId): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);
        $state = Str::random(64);
        $verifier = Str::random(64);
        $request->session()->put(self::SESSION_KEY, [
            'state' => $state,
            'verifier' => $verifier,
            'user_id' => $userId,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away($google->authorizationUrl($state, $verifier));
    }

    private function connect(Request $request, string $subject, string $email): RedirectResponse
    {
        $user = $request->user();
        if (mb_strtolower($user->email) !== $email) {
            return $this->failed($request, 'Pilih akun Google dengan email yang sama seperti akun YourBarang.');
        }

        try {
            $linked = User::whereKey($user->id)->where('email', $user->email)->whereNull('google_sub')->update([
                'google_sub' => $subject,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $linked = 0;
        }

        if (! $linked) {
            return $this->failed($request, 'Akun Google tidak dapat dihubungkan karena akun sudah terhubung.');
        }

        return to_route('dashboard')->with('notice', 'Akun Google berhasil dihubungkan.');
    }

    private function failed(Request $request, string $message): RedirectResponse
    {
        return to_route($request->user() ? 'dashboard' : 'login')->withErrors(['google' => $message]);
    }
}
