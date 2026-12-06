<?php

namespace App\Core\AuthRbac\Http\Requests;

use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Http\Requests\Concerns\NormalizesRequestInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRbacRequest extends FormRequest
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
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['nullable', 'string', 'max:60', $this->caseInsensitiveUsernameRule()],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in(InternalRole::values())],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Format kata sandi tidak valid.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
