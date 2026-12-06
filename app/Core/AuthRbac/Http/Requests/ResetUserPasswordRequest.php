<?php

namespace App\Core\AuthRbac\Http\Requests;

use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Http\Requests\Concerns\NormalizesRequestInputs;
use Illuminate\Foundation\Http\FormRequest;

class ResetUserPasswordRequest extends FormRequest
{
    use NormalizesRequestInputs;

    public function authorize(): bool
    {
        return $this->user()?->hasRole(InternalRole::Admin->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $resetRequestId = $this->input('reset_request_id');

        $this->merge([
            'reason' => $this->trimNullableInput('reason'),
            'reset_request_id' => $resetRequestId === '' ? null : $resetRequestId,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'reason' => ['nullable', 'string', 'max:255'],
            'reset_request_id' => ['nullable', 'integer', 'exists:password_reset_requests,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.string' => 'Format kata sandi baru tidak valid.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'reason.string' => 'Format catatan alasan tidak valid.',
            'reason.max' => 'Catatan alasan maksimal 255 karakter.',
            'reset_request_id.integer' => 'Referensi permintaan reset sandi tidak valid.',
            'reset_request_id.exists' => 'Permintaan reset sandi tidak ditemukan.',
        ];
    }
}
