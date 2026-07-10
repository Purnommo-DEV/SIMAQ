<?php

namespace App\Services\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    private const MAX_ATTEMPTS = 5;

    public function login(string $email, string $password, bool $remember, string $ipAddress): void
    {
        $this->ensureIsNotRateLimited($email, $ipAddress);

        $user = User::query()
            ->where('email', $email)
            ->orWhere('username', $email)
            ->first();

        $loginField = str_contains($email, '@') ? 'email' : 'username';
        $credentials = [
            $loginField => $email,
            'password' => $password,
            'status' => UserStatus::Active->value,
        ];

        if (! $user || ! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($this->throttleKey($email, $ipAddress));

            Log::warning('Login gagal.', [
                'email' => $email,
                'ip_address' => $ipAddress,
            ]);

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($email, $ipAddress));
        Auth::user()?->forceFill(['last_login_at' => now()])->save();

        Log::info('Login berhasil.', [
            'user_id' => Auth::id(),
            'ip_address' => $ipAddress,
        ]);
    }

    public function logout(Request $request): void
    {
        $userId = $request->user()?->id;

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::info('Logout berhasil.', [
            'user_id' => $userId,
            'ip_address' => $request->ip(),
        ]);
    }

    private function ensureIsNotRateLimited(string $email, string $ipAddress): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($email, $ipAddress), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($email, $ipAddress));

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    private function throttleKey(string $email, string $ipAddress): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ipAddress);
    }
}
