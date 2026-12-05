<?php

namespace App\Core\AuthRbac\Actions;

use App\Core\AuthRbac\Enums\PasswordResetStatus;
use App\Core\AuthRbac\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SubmitPasswordResetRequestAction
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /**
     * Store a password reset help request for Admin/TU verification without leaking account existence.
     *
     * @param  array{identifier: string, note?: string|null}  $data
     */
    public function handle(array $data, string $ipAddress = '127.0.0.1'): PasswordResetRequest
    {
        $throttleKey = 'password-reset|'.$ipAddress;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak permintaan reset kata sandi. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

        $identifier = trim($data['identifier']);
        $note = isset($data['note']) ? trim($data['note']) : null;

        $userId = User::findByLoginIdentifier($identifier)?->id;

        return PasswordResetRequest::query()->create([
            'identifier' => $identifier,
            'note' => $note === '' ? null : $note,
            'user_id' => $userId,
            'status' => PasswordResetStatus::Pending,
        ]);
    }
}
