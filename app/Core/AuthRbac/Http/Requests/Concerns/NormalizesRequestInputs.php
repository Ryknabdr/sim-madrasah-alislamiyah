<?php

namespace App\Core\AuthRbac\Http\Requests\Concerns;

use App\Models\User;
use Closure;

trait NormalizesRequestInputs
{
    /**
     * Normalize non-empty string values while preserving non-strings for Laravel validation rules.
     */
    protected function trimStringInput(string $key): mixed
    {
        $value = $this->input($key);

        return is_string($value) ? trim($value) : $value;
    }

    /**
     * Trim optional string input and collapse empty strings to null while preserving non-strings.
     */
    protected function trimNullableInput(string $key): mixed
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Normalize email inputs to lowercase trimmed strings when scalar.
     */
    protected function normalizeEmailInput(string $key = 'email'): mixed
    {
        $value = $this->input($key);

        return is_string($value) ? mb_strtolower(trim($value)) : $value;
    }

    /**
     * Enforce case-insensitive uniqueness on usernames across both SQLite and MySQL.
     *
     * @return Closure(string, mixed, Closure): void
     */
    protected function caseInsensitiveUsernameRule(?int $ignoreUserId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignoreUserId): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $exists = User::query()
                ->whereRaw('LOWER(username) = ?', [mb_strtolower($value)])
                ->when($ignoreUserId !== null, fn ($query) => $query->whereKeyNot($ignoreUserId))
                ->exists();

            if ($exists) {
                $fail('Username / NIP / NISN sudah terdaftar pada akun lain.');
            }
        };
    }
}
