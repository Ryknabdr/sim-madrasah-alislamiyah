<?php

namespace App\Core\AuthRbac\Http\Requests;

use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Http\Requests\Concerns\NormalizesRequestInputs;
use Illuminate\Foundation\Http\FormRequest;

class ToggleUserActiveRequest extends FormRequest
{
    use NormalizesRequestInputs;

    public function authorize(): bool
    {
        return $this->user()?->hasRole(InternalRole::Admin->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => $this->trimNullableInput('reason'),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.string' => 'Format alasan perubahan status tidak valid.',
            'reason.max' => 'Alasan perubahan status maksimal 255 karakter.',
        ];
    }
}
