<?php

namespace App\Core\AuthRbac\Actions;

use App\Core\AuthRbac\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthenticateUserAction
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /**
     * Authenticate a user using email or username (NIP/NISN) with rate limiting and active status checks.
     */
    public function handle(LoginRequest $request): User
    {
        $this->ensureIsNotRateLimited($request);

        $identifier = trim((string) $request->validated('identifier'));
        $password = (string) $request->validated('password');
        $throttleKey = $request->throttleKey();

        $user = User::findByLoginIdentifier($identifier);

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'identifier' => 'Email, username/NIP/NISN, atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda berstatus nonaktif. Silakan hubungi Admin atau Tata Usaha.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $user;
    }

    private function ensureIsNotRateLimited(LoginRequest $request): void
    {
        $throttleKey = $request->throttleKey();

        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($throttleKey);

        throw ValidationException::withMessages([
            'identifier' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }
}
