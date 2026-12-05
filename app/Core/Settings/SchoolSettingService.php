<?php

namespace App\Core\Settings;

use App\Core\Settings\Enums\SettingGroup;
use App\Core\Settings\Models\SchoolSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class SchoolSettingService
{
    /**
     * Canonical default school settings aligned with geofencing-and-scan-spec.md and local-setup-and-https-guide.md.
     *
     * @var array<string, array{group: SettingGroup, default: string}>
     */
    private const DEFINITIONS = [
        'school_name' => [
            'group' => SettingGroup::Profile,
            'default' => 'MA Al-Islamiyah Danawarih',
        ],
        'npsn' => [
            'group' => SettingGroup::Profile,
            'default' => '20364512',
        ],
        'address' => [
            'group' => SettingGroup::Profile,
            'default' => 'Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Kec. Balapulang, Kabupaten Tegal, Jawa Tengah 52464',
        ],
        'email' => [
            'group' => SettingGroup::Profile,
            'default' => 'info@maalislamiyah.sch.id',
        ],
        'phone' => [
            'group' => SettingGroup::Profile,
            'default' => '(0283) 3466102',
        ],
        'visi' => [
            'group' => SettingGroup::Profile,
            'default' => 'Terwujudnya generasi muslim berakhlakul karimah, berilmu amaliyah, dan unggul dalam prestasi.',
        ],
        'misi' => [
            'group' => SettingGroup::Profile,
            'default' => 'Menyelenggarakan pendidikan madrasah berbasis nilai keislaman, kedisiplinan, dan literasi teknologi.',
        ],
        'school_latitude' => [
            'group' => SettingGroup::Geofencing,
            'default' => '-7.073237',
        ],
        'school_longitude' => [
            'group' => SettingGroup::Geofencing,
            'default' => '109.131516',
        ],
        'geofence_radius_meters' => [
            'group' => SettingGroup::Geofencing,
            'default' => '100',
        ],
        'max_gps_accuracy_meters' => [
            'group' => SettingGroup::Geofencing,
            'default' => '50',
        ],
        'gate_qr_token' => [
            'group' => SettingGroup::Geofencing,
            'default' => 'GATE-MA-DANAWARIH',
        ],
        'check_in_time' => [
            'group' => SettingGroup::Attendance,
            'default' => '07:00',
        ],
        'check_out_time' => [
            'group' => SettingGroup::Attendance,
            'default' => '14:00',
        ],
    ];

    /**
     * Optional [min, max] safety bounds for canonical numeric keys.
     *
     * @var array<string, array{0: float|int|null, 1: float|int|null}>
     */
    private const NUMERIC_BOUNDS = [
        'school_latitude' => [-90.0, 90.0],
        'school_longitude' => [-180.0, 180.0],
        'geofence_radius_meters' => [1, null],
        'max_gps_accuracy_meters' => [1, null],
    ];

    /**
     * @return array<string, string>
     */
    public static function defaultValues(): array
    {
        $defaults = [];

        foreach (self::DEFINITIONS as $key => $definition) {
            $defaults[$key] = $definition['default'];
        }

        return $defaults;
    }

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        $defaults = self::defaultValues();

        /** @var array<string, string|null>|null $cached */
        $cached = Cache::get(SchoolSetting::CACHE_KEY);

        if (is_array($cached)) {
            return $this->mergeStoredValues($defaults, $cached);
        }

        if (! Schema::hasTable('school_settings')) {
            return $defaults;
        }

        /** @var array<string, string|null> $stored */
        $stored = SchoolSetting::query()->pluck('value', 'key')->all();
        Cache::forever(SchoolSetting::CACHE_KEY, $stored);

        return $this->mergeStoredValues($defaults, $stored);
    }

    public function flushCache(): void
    {
        Cache::forget(SchoolSetting::CACHE_KEY);
        DB::afterCommit(static function (): void {
            Cache::forget(SchoolSetting::CACHE_KEY);
        });
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    public function getFloat(string $key, ?float $default = null): float
    {
        $canonical = self::DEFINITIONS[$key]['default'] ?? null;
        $resolvedDefault = $default ?? (is_numeric($canonical) ? (float) $canonical : 0.0);
        [$min, $max] = self::NUMERIC_BOUNDS[$key] ?? [null, null];

        return $this->parseFloat(
            $this->get($key),
            $resolvedDefault,
            $min !== null ? (float) $min : null,
            $max !== null ? (float) $max : null,
        );
    }

    public function getInt(string $key, ?int $default = null): int
    {
        $canonical = self::DEFINITIONS[$key]['default'] ?? null;
        $resolvedDefault = $default ?? (is_numeric($canonical) ? (int) $canonical : 0);
        [$min, $max] = self::NUMERIC_BOUNDS[$key] ?? [null, null];

        return $this->parseInt(
            $this->get($key),
            $resolvedDefault,
            $min !== null ? (int) $min : null,
            $max !== null ? (int) $max : null,
        );
    }

    public function set(
        string $key,
        string|int|float|null $value,
        SettingGroup|string|null $group = null,
        ?int $updatedBy = null,
    ): SchoolSetting {
        $normalizedKey = trim($key);

        if ($normalizedKey === '' || mb_strlen($normalizedKey) > 80) {
            throw new InvalidArgumentException('Kunci pengaturan wajib diisi dan maksimal 80 karakter.');
        }

        $resolvedGroup = $this->resolveGroup($normalizedKey, $group);
        $resolvedUpdater = $updatedBy ?? Auth::id();
        $stringValue = $value === null ? null : trim((string) $value);

        return SchoolSetting::query()->updateOrCreate(
            ['key' => $normalizedKey],
            [
                'value' => $stringValue === '' ? null : $stringValue,
                'group' => $resolvedGroup,
                'updated_by' => $resolvedUpdater,
            ],
        );
    }

    /**
     * @param  array<string, string|int|float|null>  $values
     */
    public function setMany(
        array $values,
        SettingGroup|string|null $group = null,
        ?int $updatedBy = null,
    ): void {
        try {
            DB::transaction(function () use ($values, $group, $updatedBy): void {
                foreach ($values as $key => $value) {
                    $this->set($key, $value, $group, $updatedBy);
                }
            });
        } finally {
            $this->flushCache();
        }
    }

    /**
     * @return array{
     *     school_name: string,
     *     npsn: string,
     *     address: string,
     *     email: string,
     *     phone: string,
     *     visi: string,
     *     misi: string,
     * }
     */
    public function getProfileSettings(): array
    {
        $all = $this->all();

        return [
            'school_name' => (string) ($all['school_name'] ?? self::DEFINITIONS['school_name']['default']),
            'npsn' => (string) ($all['npsn'] ?? self::DEFINITIONS['npsn']['default']),
            'address' => (string) ($all['address'] ?? self::DEFINITIONS['address']['default']),
            'email' => (string) ($all['email'] ?? self::DEFINITIONS['email']['default']),
            'phone' => (string) ($all['phone'] ?? self::DEFINITIONS['phone']['default']),
            'visi' => (string) ($all['visi'] ?? self::DEFINITIONS['visi']['default']),
            'misi' => (string) ($all['misi'] ?? self::DEFINITIONS['misi']['default']),
        ];
    }

    /**
     * @return array{
     *     latitude: float,
     *     longitude: float,
     *     radiusMeters: int,
     *     maxAccuracyMeters: int,
     *     checkInTime: string,
     *     checkOutTime: string,
     *     gateQrToken: string,
     * }
     */
    public function getGeofenceConfig(): array
    {
        $all = $this->all();

        return [
            'latitude' => $this->parseFloat(
                $all['school_latitude'] ?? null,
                (float) self::DEFINITIONS['school_latitude']['default'],
                (float) self::NUMERIC_BOUNDS['school_latitude'][0],
                (float) self::NUMERIC_BOUNDS['school_latitude'][1],
            ),
            'longitude' => $this->parseFloat(
                $all['school_longitude'] ?? null,
                (float) self::DEFINITIONS['school_longitude']['default'],
                (float) self::NUMERIC_BOUNDS['school_longitude'][0],
                (float) self::NUMERIC_BOUNDS['school_longitude'][1],
            ),
            'radiusMeters' => $this->parseInt(
                $all['geofence_radius_meters'] ?? null,
                (int) self::DEFINITIONS['geofence_radius_meters']['default'],
                (int) self::NUMERIC_BOUNDS['geofence_radius_meters'][0],
            ),
            'maxAccuracyMeters' => $this->parseInt(
                $all['max_gps_accuracy_meters'] ?? null,
                (int) self::DEFINITIONS['max_gps_accuracy_meters']['default'],
                (int) self::NUMERIC_BOUNDS['max_gps_accuracy_meters'][0],
            ),
            'checkInTime' => $this->parseTime($all['check_in_time'] ?? null, self::DEFINITIONS['check_in_time']['default']),
            'checkOutTime' => $this->parseTime($all['check_out_time'] ?? null, self::DEFINITIONS['check_out_time']['default']),
            'gateQrToken' => (string) ($all['gate_qr_token'] ?? self::DEFINITIONS['gate_qr_token']['default']),
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     npsn: string,
     *     checkInTime: string,
     *     checkOutTime: string,
     * }
     */
    public function getInertiaSchoolProps(): array
    {
        $all = $this->all();

        return [
            'name' => (string) ($all['school_name'] ?? self::DEFINITIONS['school_name']['default']),
            'npsn' => (string) ($all['npsn'] ?? self::DEFINITIONS['npsn']['default']),
            'checkInTime' => $this->parseTime($all['check_in_time'] ?? null, self::DEFINITIONS['check_in_time']['default']),
            'checkOutTime' => $this->parseTime($all['check_out_time'] ?? null, self::DEFINITIONS['check_out_time']['default']),
        ];
    }

    public function seedDefaults(): void
    {
        try {
            DB::transaction(function (): void {
                foreach (self::DEFINITIONS as $key => $definition) {
                    SchoolSetting::query()->firstOrCreate(
                        ['key' => $key],
                        [
                            'value' => $definition['default'],
                            'group' => $definition['group'],
                        ],
                    );
                }
            });
        } finally {
            $this->flushCache();
        }
    }

    /**
     * @param  array<string, string>  $defaults
     * @param  array<string, string|null>  $stored
     * @return array<string, string|null>
     */
    private function mergeStoredValues(array $defaults, array $stored): array
    {
        foreach ($stored as $key => $value) {
            $trimmed = $value === null ? null : trim($value);

            if ($trimmed !== null && $trimmed !== '') {
                $defaults[$key] = $trimmed;
            } elseif (! array_key_exists($key, $defaults)) {
                $defaults[$key] = $trimmed;
            }
        }

        return $defaults;
    }

    private function parseTime(?string $value, string $default): string
    {
        if ($value === null) {
            return $default;
        }

        $trimmed = trim($value);

        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^((?:[01]\d|2[0-3]):[0-5]\d):[0-5]\d$/', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        return $default;
    }

    private function parseFloat(?string $value, float $default, ?float $min = null, ?float $max = null): float
    {
        if ($value === null || ! is_numeric($value)) {
            return $default;
        }

        $parsed = (float) $value;

        if (! is_finite($parsed)) {
            return $default;
        }

        if ($min !== null && $parsed < $min) {
            return $default;
        }

        if ($max !== null && $parsed > $max) {
            return $default;
        }

        return $parsed;
    }

    private function parseInt(?string $value, int $default, ?int $min = null, ?int $max = null): int
    {
        if ($value === null || ! is_numeric($value)) {
            return $default;
        }

        $floatVal = (float) $value;

        if (! is_finite($floatVal) || $floatVal > PHP_INT_MAX || $floatVal < PHP_INT_MIN) {
            return $default;
        }

        $parsed = (int) $value;

        if ($min !== null && $parsed < $min) {
            return $default;
        }

        if ($max !== null && $parsed > $max) {
            return $default;
        }

        return $parsed;
    }

    private function resolveGroup(string $key, SettingGroup|string|null $group): SettingGroup
    {
        if ($group instanceof SettingGroup) {
            return $group;
        }

        if (is_string($group)) {
            return SettingGroup::from($group);
        }

        return self::DEFINITIONS[$key]['group'] ?? SettingGroup::Profile;
    }
}
