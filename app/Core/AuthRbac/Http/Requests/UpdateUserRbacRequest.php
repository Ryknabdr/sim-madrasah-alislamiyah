<?php

namespace App\Core\AuthRbac\Http\Requests;

use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Http\Requests\Concerns\NormalizesRequestInputs;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRbacRequest extends FormRequest
{
    use NormalizesRequestInputs;

    public function authorize(): bool
    {
        return $this->user()?->hasRole(InternalRole::Admin->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->trimStringInput('name'),
            'username' => $this->trimNullableInput('username'),
            'email' => $this->normalizeEmailInput('email'),
            'phone' => $this->trimNullableInput('phone'),
            'role' => $this->trimStringInput('role'),
            'reason' => $this->trimNullableInput('reason'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User|null $targetUser */
        $targetUser = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['nullable', 'string', 'max:60', $this->caseInsensitiveUsernameRule($targetUser?->id)],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($targetUser?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in(InternalRole::values())],
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Format nama lengkap tidak valid.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'username.string' => 'Format username tidak valid.',
            'username.max' => 'Username / NIP / NISN maksimal 60 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.string' => 'Format alamat email tidak valid.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 150 karakter.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'phone.string' => 'Format nomor telepon tidak valid.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'role.required' => 'Peran RBAC wajib dipilih.',
            'role.string' => 'Format peran RBAC tidak valid.',
            'role.in' => 'Peran RBAC tidak valid.',
            'is_active.boolean' => 'Status aktif akun tidak valid.',
            'reason.string' => 'Format alasan perubahan tidak valid.',
            'reason.max' => 'Alasan perubahan maksimal 255 karakter.',
        ];
    }
}
