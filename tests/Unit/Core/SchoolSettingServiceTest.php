<?php

use App\Core\Settings\Enums\SettingGroup;
use App\Core\Settings\Models\SchoolSetting;
use App\Core\Settings\SchoolSettingService;
use App\Models\User;
use Database\Seeders\SchoolSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('it returns canonical school geofencing and attendance defaults before seeding db', function (): void {
    $service = app(SchoolSettingService::class);
    $geofence = $service->getGeofenceConfig();
    $profile = $service->getProfileSettings();
    $inertiaSchool = $service->getInertiaSchoolProps();

    expect(SchoolSetting::query()->count())->toBe(0)
        ->and($geofence)->toBe([
            'latitude' => -7.073237,
            'longitude' => 109.131516,
            'radiusMeters' => 100,
            'maxAccuracyMeters' => 50,
            'checkInTime' => '07:00',
            'checkOutTime' => '14:00',
            'gateQrToken' => 'GATE-MA-DANAWARIH',
        ])
        ->and($profile['school_name'])->toBe('MA Al-Islamiyah Danawarih')
        ->and($profile['npsn'])->toBe('20364512')
        ->and($inertiaSchool)->toBe([
            'name' => 'MA Al-Islamiyah Danawarih',
            'npsn' => '20364512',
            'checkInTime' => '07:00',
            'checkOutTime' => '14:00',
        ]);
});

test('it sets and gets individual and batched settings with typed getters and updater tracking', function (): void {
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $service = app(SchoolSettingService::class);

    $setting = $service->set('geofence_radius_meters', 150);

    expect($setting->group)->toBe(SettingGroup::Geofencing)
        ->and($setting->updated_by)->toBe($admin->id)
        ->and($setting->updater->is($admin))->toBeTrue()
        ->and($service->getInt('geofence_radius_meters'))->toBe(150);

    $service->setMany([
        'school_latitude' => ' -7.074000 ',
        'school_longitude' => '109.132000',
        'max_gps_accuracy_meters' => 35,
        'check_in_time' => '07:15',
        'check_out_time' => '14:30',
        'gate_qr_token' => 'GATE-MA-2026',
    ]);

    expect($service->getFloat('school_latitude'))->toBe(-7.074)
        ->and($service->getFloat('school_longitude'))->toBe(109.132)
        ->and($service->getInt('max_gps_accuracy_meters'))->toBe(35)
        ->and($service->get('check_in_time'))->toBe('07:15')
        ->and($service->get('check_out_time'))->toBe('14:30')
        ->and($service->get('gate_qr_token'))->toBe('GATE-MA-2026')
        ->and($service->getGeofenceConfig())->toBe([
            'latitude' => -7.074,
            'longitude' => 109.132,
            'radiusMeters' => 150,
            'maxAccuracyMeters' => 35,
            'checkInTime' => '07:15',
            'checkOutTime' => '14:30',
            'gateQrToken' => 'GATE-MA-2026',
        ]);

    // Clearing an optional/known setting falls back cleanly to canonical default instead of empty string.
    $cleared = $service->set('geofence_radius_meters', '   ');
    expect($cleared->value)->toBeNull()
        ->and($service->getInt('geofence_radius_meters'))->toBe(100);
});

test('it seeds defaults idempotently without overwriting customized values', function (): void {
    $service = app(SchoolSettingService::class);

    $service->set('geofence_radius_meters', 175);
    $service->set('check_in_time', '06:45');

    $service->seedDefaults();
    $service->seedDefaults();

    expect(SchoolSetting::query()->count())->toBe(count(SchoolSettingService::defaultValues()))
        ->and($service->getInt('geofence_radius_meters'))->toBe(175)
        ->and($service->get('check_in_time'))->toBe('06:45')
        ->and($service->getFloat('school_latitude'))->toBe(-7.073237)
        ->and($service->getInt('max_gps_accuracy_meters'))->toBe(50);
});

test('it rejects invalid explicit setting group enum value', function (): void {
    $service = app(SchoolSettingService::class);

    expect(fn (): SchoolSetting => $service->set('custom_key', 'val', 'invalid_group'))
        ->toThrow(ValueError::class);

    foreach (SettingGroup::cases() as $group) {
        expect($group->label())->toBeString()->not->toBeEmpty();
    }
});

test('inertia middleware shares updated school settings from database on login page', function (): void {
    $service = app(SchoolSettingService::class);
    $service->setMany([
        'school_name' => 'MA Al-Islamiyah Danawarih Kab. Tegal',
        'npsn' => '20364512',
        'check_in_time' => '06:55',
        'check_out_time' => '14:15',
    ]);

    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Auth/Login')
            ->where('school.name', 'MA Al-Islamiyah Danawarih Kab. Tegal')
            ->where('school.npsn', '20364512')
            ->where('school.checkInTime', '06:55')
            ->where('school.checkOutTime', '14:15')
            ->where('activePeriod', null));
});

test('it falls back to canonical numeric defaults when non numeric values exist in database', function (): void {
    SchoolSetting::query()->create([
        'key' => 'school_latitude',
        'value' => 'not-a-float',
        'group' => SettingGroup::Geofencing,
    ]);
    SchoolSetting::query()->create([
        'key' => 'geofence_radius_meters',
        'value' => 'seratus-meter',
        'group' => SettingGroup::Geofencing,
    ]);

    $geofence = app(SchoolSettingService::class)->getGeofenceConfig();

    expect($geofence['latitude'])->toBe(-7.073237)
        ->and($geofence['radiusMeters'])->toBe(100);
});

test('it rolls back set many batch updates atomically when an error occurs mid transaction', function (): void {
    $service = app(SchoolSettingService::class);
    $service->set('geofence_radius_meters', 120);

    SchoolSetting::saving(static function (SchoolSetting $model): void {
        if ($model->key === 'fail_trigger_setting') {
            throw new RuntimeException('Simulated mid-batch failure');
        }
    });

    try {
        $service->setMany([
            'geofence_radius_meters' => 999,
            'fail_trigger_setting' => 'boom',
        ]);
        $this->fail('Expected RuntimeException was not thrown.');
    } catch (RuntimeException) {
        // Expected transaction rollback
    } finally {
        SchoolSetting::flushEventListeners();
        SchoolSetting::clearBootedModels();
    }

    expect($service->getInt('geofence_radius_meters'))->toBe(120)
        ->and(SchoolSetting::query()->where('key', 'fail_trigger_setting')->exists())->toBeFalse();
});

test('it gracefully returns canonical defaults when school settings table does not exist', function (): void {
    Schema::drop('school_settings');

    $service = app(SchoolSettingService::class);

    expect($service->all())->toBe(SchoolSettingService::defaultValues())
        ->and($service->getGeofenceConfig()['radiusMeters'])->toBe(100)
        ->and($service->getInertiaSchoolProps()['name'])->toBe('MA Al-Islamiyah Danawarih');
});

test('it caches settings across repeated reads and invalidates automatically on update', function (): void {
    $admin = User::factory()->create();
    $service = app(SchoolSettingService::class);
    $service->set('geofence_radius_meters', 125, updatedBy: $admin->id);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        expect($service->getInt('geofence_radius_meters'))->toBe(125)
            ->and($service->getGeofenceConfig()['radiusMeters'])->toBe(125)
            ->and($service->getInertiaSchoolProps()['checkInTime'])->toBe('07:00');

        $queryCountOnColdThenWarmRead = count(DB::getQueryLog());
        expect($queryCountOnColdThenWarmRead)->toBeLessThanOrEqual(2);

        $service->set('geofence_radius_meters', 180, updatedBy: $admin->id);
        expect($service->getInt('geofence_radius_meters'))->toBe(180)
            ->and($admin->updatedSchoolSettings()->count())->toBe(1);
    } finally {
        DB::disableQueryLog();
    }
});

test('it validates time formats whitespace values invalid keys and runs school setting seeder idempotently', function (): void {
    SchoolSetting::query()->create([
        'key' => 'school_name',
        'value' => '   ',
        'group' => SettingGroup::Profile,
    ]);
    SchoolSetting::query()->create([
        'key' => 'check_in_time',
        'value' => '07:15:00',
        'group' => SettingGroup::Attendance,
    ]);
    SchoolSetting::query()->create([
        'key' => 'check_out_time',
        'value' => '25:99',
        'group' => SettingGroup::Attendance,
    ]);

    $service = app(SchoolSettingService::class);
    $props = $service->getInertiaSchoolProps();

    expect($props['name'])->toBe('MA Al-Islamiyah Danawarih')
        ->and($props['checkInTime'])->toBe('07:15')
        ->and($props['checkOutTime'])->toBe('14:00');

    expect(fn (): SchoolSetting => $service->set('   ', 'val'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn (): SchoolSetting => $service->set(str_repeat('k', 81), 'val'))
        ->toThrow(InvalidArgumentException::class);

    $this->seed(SchoolSettingSeeder::class);
    $this->seed(SchoolSettingSeeder::class);

    expect(SchoolSetting::query()->count())->toBe(count(SchoolSettingService::defaultValues()))
        ->and($service->get('check_in_time'))->toBe('07:15:00')
        ->and($service->getGeofenceConfig()['checkInTime'])->toBe('07:15');
});

test('it enforces positive bounds coordinate limits and canonical fallback on direct typed getters', function (): void {
    $service = app(SchoolSettingService::class);
    $service->setMany([
        'school_latitude' => '95.5',
        'school_longitude' => '-190.2',
        'geofence_radius_meters' => '0',
        'max_gps_accuracy_meters' => '-25',
    ]);

    expect($service->getFloat('school_latitude'))->toBe(-7.073237)
        ->and($service->getFloat('school_longitude'))->toBe(109.131516)
        ->and($service->getInt('geofence_radius_meters'))->toBe(100)
        ->and($service->getInt('max_gps_accuracy_meters'))->toBe(50)
        ->and($service->getGeofenceConfig())->toBe([
            'latitude' => -7.073237,
            'longitude' => 109.131516,
            'radiusMeters' => 100,
            'maxAccuracyMeters' => 50,
            'checkInTime' => '07:00',
            'checkOutTime' => '14:00',
            'gateQrToken' => 'GATE-MA-DANAWARIH',
        ]);

    $service->set('school_latitude', '1e999');
    expect($service->getFloat('school_latitude'))->toBe(-7.073237);

    $service->set('custom_numeric', 'not-a-number');
    expect($service->getInt('custom_numeric', 7))->toBe(7);
});

test('it evicts warm cache on delete and set many updates', function (): void {
    $service = app(SchoolSettingService::class);
    $setting = $service->set('geofence_radius_meters', 160);

    expect($service->getInt('geofence_radius_meters'))->toBe(160);

    $service->setMany(['geofence_radius_meters' => 210]);
    expect($service->getInt('geofence_radius_meters'))->toBe(210);

    $setting->refresh();
    $setting->delete();

    expect($service->getInt('geofence_radius_meters'))->toBe(100);
});
