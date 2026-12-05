<?php

namespace App\Core\AuthRbac\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Email, username, NIP, atau NISN wajib diisi.',
            'identifier.string' => 'Format pengenal login tidak valid.',
            'identifier.max' => 'Pengenal login maksimal 150 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Format kata sandi tidak valid.',
            'remember.boolean' => 'Opsi ingat sesi tidak valid.',
        ];
    }

    public function throttleKey(): string
    {
        $identifier = trim((string) $this->input('identifier', ''));

        return Str::transliterate(Str::lower($identifier).'|'.$this->ip());
    }
}
