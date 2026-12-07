<?php

use App\Core\Audit\Enums\AuditModule;
use App\Core\Audit\Models\AuditLog;
use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\Settings\Models\SchoolSetting;
use App\Core\Settings\SchoolSettingService;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SchoolSettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

/**
 * Valid baseline payload aligned with canonical school defaults.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validSchoolSettingsPayload(array $overrides = []): array
{
    return array_merge([
        'school_name' => 'MA Al-Islamiyah Danawarih',
        'npsn' => '20364512',
        'address' => 'Jl. Ki Gede Sebayu, RT.04/RW.04, Dukuhkandang, Danawarih, Kec. Balapulang, Kabupaten Tegal, Jawa Tengah 52464',
        'email' => 'info@maalislamiyah.sch.id',
        'phone' => '(0283) 3466102',
        'visi' => 'Terwujudnya generasi muslim berakhlakul karimah, berilmu amaliyah, dan unggul dalam prestasi.',
        'misi' => 'Menyelenggarakan pendidikan madrasah berbasis nilai keislaman, kedisiplinan, dan literasi teknologi.',
        'school_latitude' => '-7.073237',
        'school_longitude' => '109.131516',
        'geofence_radius_meters' => 100,
        'max_gps_accuracy_meters' => 50,
        'check_in_time' => '07:00',
        'check_out_time' => '14:00',
        'gate_qr_token' => 'GATE-MA-DANAWARIH',
        'reason' => '',
    ], $overrides);
}

beforeEach(function (): void {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(RolePermissionSeeder::class);
    $this->seed(SchoolSettingSeeder::class);
});

test('guests are redirected to login when accessing or mutating admin settings', function (string $method, string $uri): void {
    $response = $this->call($method, $uri, validSchoolSettingsPayload());

    $response->assertRedirect('/login');
})->with([
    'settings show' => ['GET', '/admin/settings'],
    'settings update' => ['PUT', '/admin/settings'],
]);

test('all five non-admin roles receive http 403 when viewing or updating admin settings', function (string $role): void {
    $actor = User::factory()->withRole($role)->create();

    $this->actingAs($actor)->get('/admin/settings')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Forbidden')->where('status', 403));

    $this->actingAs($actor)->put('/admin/settings', validSchoolSettingsPayload([
        'school_name' => 'Perubahan Ilegal',
        'geofence_radius_meters' => 250,
    ]))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Forbidden')->where('status', 403));

    expect(app(SchoolSettingService::class)->get('school_name'))->toBe('MA Al-Islamiyah Danawarih')
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    InternalRole::Tu->value,
    InternalRole::Headmaster->value,
    InternalRole::Treasurer->value,
    InternalRole::Teacher->value,
    InternalRole::Student->value,
]);

test('inactive admin users are redirected to login and cannot access or update admin settings', function (): void {
    $inactiveAdmin = User::factory()->withRole(InternalRole::Admin)->inactive()->create();

    $this->actingAs($inactiveAdmin)->get('/admin/settings')
        ->assertRedirect('/login');

    $this->actingAs($inactiveAdmin)->put('/admin/settings', validSchoolSettingsPayload([
        'geofence_radius_meters' => 300,
    ]))->assertRedirect('/login');

    expect(app(SchoolSettingService::class)->getInt('geofence_radius_meters'))->toBe(100)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('admin can view school and geofencing settings page with canonical values', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create();

    $this->actingAs($admin)->get('/admin/settings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Core/SettingsGeofence')
            ->where('settings.school_name', 'MA Al-Islamiyah Danawarih')
            ->where('settings.npsn', '20364512')
            ->where('settings.school_latitude', '-7.073237')
            ->where('settings.school_longitude', '109.131516')
            ->where('settings.geofence_radius_meters', 100)
            ->where('settings.max_gps_accuracy_meters', 50)
            ->where('settings.check_in_time', '07:00')
            ->where('settings.check_out_time', '14:00')
            ->where('settings.gate_qr_token', 'GATE-MA-DANAWARIH')
            ->where('defaults.geofence_radius_meters', 100)
            ->where('lastUpdated.at', null)
            ->where('lastUpdated.by', null)
        );
});

test('admin can update school profile and geofencing settings atomically with cache invalidation shared props update and audit log', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create([
        'name' => 'Abdul Muiz, S.Kom.',
    ]);

    $service = app(SchoolSettingService::class);
    expect($service->getInt('geofence_radius_meters'))->toBe(100);

    $response = $this->actingAs($admin)
        ->from('/admin/settings')
        ->put('/admin/settings', [
            'school_name' => 'MA Al-Islamiyah Danawarih Unggulan',
            'npsn' => '20364519',
            'address' => 'Jl. Ki Gede Sebayu No. 10, Danawarih, Tegal',
            'email' => 'ADMIN.SEKOLAH@MAALISLAMIYAH.SCH.ID',
            'phone' => '(0283) 999888',
            'visi' => 'Visi terbaru madrasah terintegrasi.',
            'misi' => 'Misi terbaru madrasah terintegrasi.',
            'school_latitude' => '-7.074125',
            'school_longitude' => '109.13245',
            'geofence_radius_meters' => 120,
            'max_gps_accuracy_meters' => 35,
            'check_in_time' => '07:15',
            'check_out_time' => '14:30',
            'gate_qr_token' => 'gate-ma-baru',
            'reason' => 'Kalibrasi GPS halaman upacara dan penyesuaian jam Ramadhan',
        ]);

    $response->assertRedirect('/admin/settings')
        ->assertSessionHas('success');

    expect($service->get('school_name'))->toBe('MA Al-Islamiyah Danawarih Unggulan')
        ->and($service->get('npsn'))->toBe('20364519')
        ->and($service->get('email'))->toBe('admin.sekolah@maalislamiyah.sch.id')
        ->and($service->getGeofenceConfig())->toBe([
            'latitude' => -7.074125,
            'longitude' => 109.13245,
            'radiusMeters' => 120,
            'maxAccuracyMeters' => 35,
            'checkInTime' => '07:15',
            'checkOutTime' => '14:30',
            'gateQrToken' => 'GATE-MA-BARU',
        ]);

    $this->assertDatabaseHas('school_settings', [
        'key' => 'geofence_radius_meters',
        'value' => '120',
        'updated_by' => $admin->id,
    ]);

    $auditLog = AuditLog::query()->latest('id')->first();

    expect($auditLog)->not->toBeNull()
        ->and($auditLog->module)->toBe(AuditModule::Core)
        ->and($auditLog->action)->toBe('update_geofencing')
        ->and($auditLog->target_type)->toBe(SchoolSetting::class)
        ->and($auditLog->target_id)->toBeNull()
        ->and($auditLog->user_id)->toBe($admin->id)
        ->and($auditLog->reason)->toBe('Kalibrasi GPS halaman upacara dan penyesuaian jam Ramadhan')
        ->and($auditLog->old_values['geofence_radius_meters'])->toBe('100')
        ->and($auditLog->new_values['geofence_radius_meters'])->toBe('120')
        ->and($auditLog->new_values['gate_qr_token'])->toBe('GATE-MA-BARU');

    $this->actingAs($admin)->get('/admin/settings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Core/SettingsGeofence')
            ->where('settings.school_name', 'MA Al-Islamiyah Danawarih Unggulan')
            ->where('settings.email', 'admin.sekolah@maalislamiyah.sch.id')
            ->where('settings.gate_qr_token', 'GATE-MA-BARU')
            ->where('settings.geofence_radius_meters', 120)
            ->where('lastUpdated.by', 'Abdul Muiz, S.Kom.')
            ->where('lastUpdated.at', fn (mixed $value): bool => is_string($value) && $value !== '')
        );

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('school.name', 'MA Al-Islamiyah Danawarih Unggulan')
            ->where('school.npsn', '20364519')
            ->where('school.checkInTime', '07:15')
            ->where('school.checkOutTime', '14:30')
        );
});

test('partial settings update only mutates changed keys preserves prior updater on untouched keys and keeps last updated deterministic', function (): void {
    $tu = User::factory()->withRole(InternalRole::Tu)->create(['name' => 'Staf TU']);
    $admin = User::factory()->withRole(InternalRole::Admin)->create(['name' => 'Operator Admin']);

    app(SchoolSettingService::class)->set('visi', 'Visi publik dari TU', updatedBy: $tu->id);

    $this->actingAs($admin)
        ->from('/admin/settings')
        ->put('/admin/settings', validSchoolSettingsPayload([
            'visi' => 'Visi publik dari TU',
            'geofence_radius_meters' => 175,
        ]))
        ->assertRedirect('/admin/settings')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('school_settings', [
        'key' => 'visi',
        'updated_by' => $tu->id,
    ]);
    $this->assertDatabaseHas('school_settings', [
        'key' => 'geofence_radius_meters',
        'value' => '175',
        'updated_by' => $admin->id,
    ]);

    $auditLog = AuditLog::query()->latest('id')->first();

    expect($auditLog)->not->toBeNull()
        ->and($auditLog->old_values)->toBe(['geofence_radius_meters' => '100'])
        ->and($auditLog->new_values)->toBe(['geofence_radius_meters' => '175']);

    $this->actingAs($admin)->get('/admin/settings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('lastUpdated.by', 'Operator Admin')
            ->where('lastUpdated.at', fn (mixed $value): bool => is_string($value) && $value !== '')
        );
});

test('tiny and negative-zero coordinates persist and render without scientific notation or negative zero', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create();

    $this->actingAs($admin)
        ->from('/admin/settings')
        ->put('/admin/settings', validSchoolSettingsPayload([
            'school_latitude' => '-0.0',
            'school_longitude' => '0.00001',
        ]))
        ->assertRedirect('/admin/settings')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('school_settings', [
        'key' => 'school_latitude',
        'value' => '0',
    ]);
    $this->assertDatabaseHas('school_settings', [
        'key' => 'school_longitude',
        'value' => '0.00001',
    ]);

    $this->actingAs($admin)->get('/admin/settings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('settings.school_latitude', '0')
            ->where('settings.school_longitude', '0.00001')
        );
});

test('submitting identical settings redirects cleanly with info flash without writing duplicate audit logs', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create();

    $response = $this->actingAs($admin)
        ->from('/admin/settings')
        ->put('/admin/settings', validSchoolSettingsPayload());

    $response->assertRedirect('/admin/settings')
        ->assertSessionHas('info');

    expect(AuditLog::query()->count())->toBe(0);
});

test('admin settings rejects invalid coordinates radius accuracy schedule times token and non-scalar inputs with 422', function (array $overrides, string $errorField): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create();

    $response = $this->actingAs($admin)
        ->from('/admin/settings')
        ->put('/admin/settings', validSchoolSettingsPayload($overrides));

    $response->assertRedirect('/admin/settings')
        ->assertSessionHasErrors([$errorField]);

    expect(app(SchoolSettingService::class)->getInt('geofence_radius_meters'))->toBe(100)
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'latitude above 90' => [['school_latitude' => '91.5'], 'school_latitude'],
    'latitude below -90' => [['school_latitude' => '-90.1'], 'school_latitude'],
    'longitude above 180' => [['school_longitude' => '180.5'], 'school_longitude'],
    'radius below 10' => [['geofence_radius_meters' => 5], 'geofence_radius_meters'],
    'radius above 5000' => [['geofence_radius_meters' => 6000], 'geofence_radius_meters'],
    'accuracy below 5' => [['max_gps_accuracy_meters' => 2], 'max_gps_accuracy_meters'],
    'invalid check in format' => [['check_in_time' => '25:99'], 'check_in_time'],
    'invalid check out format' => [['check_out_time' => '99:00'], 'check_out_time'],
    'check out equal to check in' => [['check_in_time' => '07:00', 'check_out_time' => '07:00'], 'check_out_time'],
    'check out earlier than check in' => [['check_in_time' => '08:00', 'check_out_time' => '07:30'], 'check_out_time'],
    'gate qr token too short' => [['gate_qr_token' => 'AB'], 'gate_qr_token'],
    'gate qr token with spaces' => [['gate_qr_token' => 'GATE MA'], 'gate_qr_token'],
    'npsn non numeric' => [['npsn' => 'ABC12345'], 'npsn'],
    'invalid school email' => [['email' => 'bukan-email'], 'email'],
    'whitespace school name' => [['school_name' => '   '], 'school_name'],
    'non scalar school name' => [['school_name' => ['array_payload']], 'school_name'],
]);
