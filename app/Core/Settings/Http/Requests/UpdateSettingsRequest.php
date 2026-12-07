<?php

namespace App\Core\Settings\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Authorize administrators who hold the settings management permission.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('core.settings.manage') ?? false;
    }

    /**
     * Normalize scalar string inputs while leaving non-scalars untouched for validation.
     */
    protected function prepareForValidation(): void
    {
        $trimmedStrings = [
            'school_name',
            'npsn',
            'address',
            'phone',
            'visi',
            'misi',
            'school_latitude',
            'school_longitude',
            'geofence_radius_meters',
            'max_gps_accuracy_meters',
            'check_in_time',
            'check_out_time',
        ];

        $merged = [];

        foreach ($trimmedStrings as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $merged[$field] = trim($value);
            }
        }

        $email = $this->input('email');
        if (is_string($email)) {
            $merged['email'] = mb_strtolower(trim($email));
        }

        $gateQrToken = $this->input('gate_qr_token');
        if (is_string($gateQrToken)) {
            $merged['gate_qr_token'] = mb_strtoupper(trim($gateQrToken));
        }

        $reason = $this->input('reason');
        if (is_string($reason)) {
            $trimmedReason = trim($reason);
            $merged['reason'] = $trimmedReason === '' ? null : $trimmedReason;
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:150'],
            'npsn' => ['required', 'string', 'regex:/^\d{6,20}$/'],
            'address' => ['required', 'string', 'max:500'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'visi' => ['required', 'string', 'max:1000'],
            'misi' => ['required', 'string', 'max:2000'],
            'school_latitude' => ['required', 'numeric', 'between:-90,90'],
            'school_longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:5', 'max:500'],
            'check_in_time' => ['required', 'string', 'date_format:H:i'],
            'check_out_time' => [
                'required',
                'string',
                'date_format:H:i',
                $this->afterCheckInTimeRule(),
            ],
            'gate_qr_token' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'school_name.required' => 'Nama madrasah wajib diisi.',
            'school_name.string' => 'Nama madrasah harus berupa teks.',
            'school_name.max' => 'Nama madrasah maksimal 150 karakter.',
            'npsn.required' => 'NPSN madrasah wajib diisi.',
            'npsn.string' => 'NPSN madrasah harus berupa teks.',
            'npsn.regex' => 'NPSN madrasah harus terdiri dari 6 sampai 20 digit angka.',
            'address.required' => 'Alamat lengkap madrasah wajib diisi.',
            'address.string' => 'Alamat lengkap harus berupa teks.',
            'address.max' => 'Alamat lengkap maksimal 500 karakter.',
            'email.required' => 'Alamat email resmi madrasah wajib diisi.',
            'email.string' => 'Alamat email harus berupa teks.',
            'email.email' => 'Format alamat email resmi madrasah tidak valid.',
            'email.max' => 'Alamat email maksimal 150 karakter.',
            'phone.required' => 'Nomor telepon madrasah wajib diisi.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'visi.required' => 'Visi madrasah wajib diisi.',
            'visi.string' => 'Visi madrasah harus berupa teks.',
            'visi.max' => 'Visi madrasah maksimal 1000 karakter.',
            'misi.required' => 'Misi madrasah wajib diisi.',
            'misi.string' => 'Misi madrasah harus berupa teks.',
            'misi.max' => 'Misi madrasah maksimal 2000 karakter.',
            'school_latitude.required' => 'Koordinat lintang (latitude) madrasah wajib diisi.',
            'school_latitude.numeric' => 'Koordinat lintang (latitude) harus berupa angka.',
            'school_latitude.between' => 'Koordinat lintang (latitude) harus berada di antara -90 dan 90.',
            'school_longitude.required' => 'Koordinat bujur (longitude) madrasah wajib diisi.',
            'school_longitude.numeric' => 'Koordinat bujur (longitude) harus berupa angka.',
            'school_longitude.between' => 'Koordinat bujur (longitude) harus berada di antara -180 dan 180.',
            'geofence_radius_meters.required' => 'Radius geofencing (meter) wajib diisi.',
            'geofence_radius_meters.integer' => 'Radius geofencing harus berupa bilangan bulat meter.',
            'geofence_radius_meters.min' => 'Radius geofencing minimal 10 meter.',
            'geofence_radius_meters.max' => 'Radius geofencing maksimal 5000 meter.',
            'max_gps_accuracy_meters.required' => 'Batas akurasi sinyal GPS (meter) wajib diisi.',
            'max_gps_accuracy_meters.integer' => 'Batas akurasi GPS harus berupa bilangan bulat meter.',
            'max_gps_accuracy_meters.min' => 'Batas akurasi GPS minimal 5 meter.',
            'max_gps_accuracy_meters.max' => 'Batas akurasi GPS maksimal 500 meter.',
            'check_in_time.required' => 'Jam masuk wajib diisi.',
            'check_in_time.string' => 'Jam masuk harus berupa teks.',
            'check_in_time.date_format' => 'Format jam masuk harus HH:MM (contoh: 07:00).',
            'check_out_time.required' => 'Jam pulang wajib diisi.',
            'check_out_time.string' => 'Jam pulang harus berupa teks.',
            'check_out_time.date_format' => 'Format jam pulang harus HH:MM (contoh: 14:00).',
            'gate_qr_token.required' => 'Token QR gerbang madrasah wajib diisi.',
            'gate_qr_token.string' => 'Token QR gerbang harus berupa teks.',
            'gate_qr_token.min' => 'Token QR gerbang minimal 4 karakter.',
            'gate_qr_token.max' => 'Token QR gerbang maksimal 50 karakter.',
            'gate_qr_token.regex' => 'Token QR gerbang hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'reason.string' => 'Alasan perubahan harus berupa teks.',
            'reason.max' => 'Alasan perubahan maksimal 255 karakter.',
        ];
    }

    /**
     * Validate that check-out time is strictly later than check-in time in HH:MM format.
     *
     * @return Closure(string, mixed, Closure): void
     */
    private function afterCheckInTimeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $checkIn = $this->input('check_in_time');

            if (! is_string($value) || ! is_string($checkIn)) {
                return;
            }

            if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) !== 1
                || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $checkIn) !== 1) {
                return;
            }

            if ($value <= $checkIn) {
                $fail('Jam pulang harus lebih akhir daripada jam masuk.');
            }
        };
    }
}
