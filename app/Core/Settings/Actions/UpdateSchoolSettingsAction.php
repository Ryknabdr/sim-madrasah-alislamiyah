<?php

namespace App\Core\Settings\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Audit\Enums\AuditModule;
use App\Core\Settings\Models\SchoolSetting;
use App\Core\Settings\SchoolSettingService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateSchoolSettingsAction
{
    /**
     * Canonical setting keys managed by the Admin Settings & Geofencing screen.
     *
     * @var list<string>
     */
    private const SETTING_KEYS = [
        'school_name',
        'npsn',
        'address',
        'email',
        'phone',
        'visi',
        'misi',
        'school_latitude',
        'school_longitude',
        'geofence_radius_meters',
        'max_gps_accuracy_meters',
        'gate_qr_token',
        'check_in_time',
        'check_out_time',
    ];

    public function __construct(
        private readonly SchoolSettingService $settingService,
    ) {}

    /**
     * Persist updated school profile, geofencing, and attendance hour settings inside an ACID transaction.
     * Returns true if at least one setting value changed, or false if submitted values match existing state.
     *
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated, User $actor): bool
    {
        $normalizedPayload = [
            'school_name' => trim((string) $validated['school_name']),
            'npsn' => trim((string) $validated['npsn']),
            'address' => trim((string) $validated['address']),
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'phone' => trim((string) $validated['phone']),
            'visi' => trim((string) $validated['visi']),
            'misi' => trim((string) $validated['misi']),
            'school_latitude' => self::formatCoordinate((float) $validated['school_latitude']),
            'school_longitude' => self::formatCoordinate((float) $validated['school_longitude']),
            'geofence_radius_meters' => (string) (int) $validated['geofence_radius_meters'],
            'max_gps_accuracy_meters' => (string) (int) $validated['max_gps_accuracy_meters'],
            'gate_qr_token' => mb_strtoupper(trim((string) $validated['gate_qr_token'])),
            'check_in_time' => trim((string) $validated['check_in_time']),
            'check_out_time' => trim((string) $validated['check_out_time']),
        ];

        $rawReason = isset($validated['reason']) && is_string($validated['reason'])
            ? trim($validated['reason'])
            : null;
        $reason = $rawReason === '' ? null : $rawReason;

        return DB::transaction(function () use ($normalizedPayload, $reason, $actor): bool {
            $currentAll = $this->settingService->all();

            $oldValues = [];
            $newValues = [];

            foreach (self::SETTING_KEYS as $key) {
                $previous = $currentAll[$key] ?? null;
                $next = $normalizedPayload[$key];

                if ($this->hasChanged($key, $previous, $next)) {
                    $oldValues[$key] = $previous;
                    $newValues[$key] = $next;
                }
            }

            if ($newValues === []) {
                return false;
            }

            $this->settingService->setMany($newValues, null, $actor->id);

            AuditLogger::record(
                module: AuditModule::Core,
                action: 'update_geofencing',
                targetType: SchoolSetting::class,
                targetId: null,
                oldValues: $oldValues,
                newValues: $newValues,
                reason: $reason ?? 'Pembaruan profil madrasah dan konfigurasi geofencing GPS',
                userId: $actor->id,
            );

            return true;
        });
    }

    public static function formatCoordinate(float $coordinate): string
    {
        $rounded = round($coordinate, 7);
        $formatted = rtrim(rtrim(sprintf('%.7F', $rounded), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }

    private function hasChanged(string $key, ?string $previous, string $next): bool
    {
        if (in_array($key, ['school_latitude', 'school_longitude'], true)) {
            if ($previous === null || ! is_numeric($previous)) {
                return true;
            }

            return round((float) $previous, 7) !== round((float) $next, 7);
        }

        return $previous !== $next;
    }
}
