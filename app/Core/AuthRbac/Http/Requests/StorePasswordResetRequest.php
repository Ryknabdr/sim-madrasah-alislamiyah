<?php

namespace App\Core\AuthRbac\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePasswordResetRequest extends FormRequest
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
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Email, username, NIP, atau NISN wajib diisi.',
            'identifier.string' => 'Format pengenal akun tidak valid.',
            'identifier.max' => 'Pengenal akun maksimal 150 karakter.',
            'note.string' => 'Format catatan tambahan tidak valid.',
            'note.max' => 'Catatan tambahan maksimal 255 karakter.',
        ];
    }
}
