<?php

use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Enums\PasswordResetStatus;
use App\Core\AuthRbac\Models\PasswordResetRequest;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(RolePermissionSeeder::class);
});

test('guest can render login page and authenticated user is redirected to dashboard', function (): void {
    $guestResponse = $this->get('/login');

    $guestResponse->assertOk();
    $guestResponse->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Login')
        ->where('auth.user', null)
        ->where('school.npsn', '20364512')
        ->where('activePeriod', null)
    );

    $user = User::factory()->withRole(InternalRole::Student)->create();

    $authResponse = $this->actingAs($user)->get('/login');

    $authResponse->assertRedirect('/dashboard');
});

test('guests are redirected to login when accessing protected routes', function (string $uri): void {
    $response = $this->get($uri);

    $response->assertRedirect('/login');
})->with([
    'dashboard' => ['/dashboard'],
    'admin entry' => ['/admin'],
]);

test('all six internal roles can log in via email and receive matching inertia shared props', function (string $role, string $expectedPermission): void {
    $user = User::factory()->withRole($role)->create([
        'name' => 'Pengguna '.$role,
        'email' => $role.'@maalislamiyah.sch.id',
        'password' => 'password123',
    ]);

    $loginResponse = $this->post('/login', [
        'identifier' => '  '.strtoupper($user->email).'  ',
        'password' => 'password123',
    ]);

    $loginResponse->assertRedirect('/dashboard');
    $loginResponse->assertSessionHas('success');
    $this->assertAuthenticatedAs($user);

    $dashboardResponse = $this->get('/dashboard');

    $dashboardResponse->assertOk();
    $dashboardResponse->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Index')
        ->where('auth.user.id', $user->id)
        ->where('auth.user.email', $user->email)
        ->where('auth.user.role', $role)
        ->where('auth.role', $role)
        ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains($expectedPermission))
        ->where('school.name', 'MA Al-Islamiyah Danawarih')
        ->where('school.checkInTime', '07:00')
        ->where('school.checkOutTime', '14:00')
        ->where('activePeriod', null)
    );
})->with([
    'admin' => [InternalRole::Admin->value, 'core.users.manage'],
    'tu' => [InternalRole::Tu->value, 'academic.master.manage'],
    'headmaster' => [InternalRole::Headmaster->value, 'finance.report.view'],
    'treasurer' => [InternalRole::Treasurer->value, 'finance.payment.record'],
    'teacher' => [InternalRole::Teacher->value, 'attendance.piket.scan'],
    'student' => [InternalRole::Student->value, 'finance.portal.view'],
]);

test('students and staff can log in using username holding nisn or nip', function (string $role, string $identifier): void {
    $user = User::factory()->withRole($role)->create([
        'username' => $identifier,
        'password' => 'password123',
    ]);

    $response = $this->post('/login', [
        'identifier' => $identifier,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
})->with([
    'student nisn' => [InternalRole::Student->value, '0081245901'],
    'teacher nip' => [InternalRole::Teacher->value, '198501012010011001'],
]);

test('login fails with invalid credentials and leaves user as guest', function (): void {
    User::factory()->withRole(InternalRole::Tu)->create([
        'email' => 'tu.khadijah@maalislamiyah.sch.id',
        'password' => 'password123',
    ]);

    $response = $this->from('/login')->post('/login', [
        'identifier' => 'tu.khadijah@maalislamiyah.sch.id',
        'password' => 'salah-total',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('identifier');
    $this->assertGuest();
});

test('inactive users cannot log in via email or username even with valid password', function (): void {
    $inactiveStudent = User::factory()->inactive()->withRole(InternalRole::Student)->create([
        'email' => 'lulus@siswa.sch.id',
        'username' => '0081245999',
        'password' => 'password123',
    ]);

    $emailAttempt = $this->from('/login')->post('/login', [
        'identifier' => $inactiveStudent->email,
        'password' => 'password123',
    ]);

    $emailAttempt->assertRedirect('/login');
    $emailAttempt->assertSessionHasErrors('identifier');
    $this->assertGuest();

    $usernameAttempt = $this->from('/login')->post('/login', [
        'identifier' => $inactiveStudent->username,
        'password' => 'password123',
    ]);

    $usernameAttempt->assertRedirect('/login');
    $usernameAttempt->assertSessionHasErrors('identifier');
    $this->assertGuest();
});

test('active_user middleware logs out an active session if the user becomes inactive', function (): void {
    $user = User::factory()->withRole(InternalRole::Teacher)->create();

    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
    $response->assertSessionHas('error');
    $this->assertGuest();
});

test('login applies rate limiting after five consecutive failed attempts and resets on success', function (): void {
    $user = User::factory()->withRole(InternalRole::Teacher)->create([
        'email' => 'guru.ridwan@maalislamiyah.sch.id',
        'password' => 'password123',
    ]);
    $otherUser = User::factory()->withRole(InternalRole::Student)->create([
        'email' => 'siswa.lain@siswa.sch.id',
        'password' => 'password123',
    ]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->from('/login')->post('/login', [
            'identifier' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('identifier');
    }

    $blockedResponse = $this->from('/login')->post('/login', [
        'identifier' => $user->email,
        'password' => 'password123',
    ]);

    $blockedResponse->assertRedirect('/login');
    $blockedResponse->assertSessionHasErrors('identifier');
    $this->assertGuest();

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->from('/login')->post('/login', [
            'identifier' => $otherUser->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('identifier');
    }

    $otherResponse = $this->post('/login', [
        'identifier' => $otherUser->email,
        'password' => 'password123',
    ]);

    $otherResponse->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($otherUser);

    $this->post('/logout')->assertRedirect('/login');

    // Counter must have cleared on success so 4 more failures followed by a valid login still succeed.
    for ($attempt = 1; $attempt <= 4; $attempt++) {
        $this->from('/login')->post('/login', [
            'identifier' => $otherUser->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('identifier');
    }

    $this->post('/login', [
        'identifier' => $otherUser->email,
        'password' => 'password123',
    ])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($otherUser);

    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');
    RateLimiter::clear(strtolower($otherUser->email).'|127.0.0.1');
});

test('authenticated user can log out cleanly', function (): void {
    $user = User::factory()->withRole(InternalRole::Treasurer)->create();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect('/login');
    $response->assertSessionHas('success');
    $this->assertGuest();
});

test('role permission seeder is idempotent and does not grant admin business module permissions', function (): void {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::findByName(InternalRole::Admin->value, 'web');

    expect(Role::query()->count())->toBe(6)
        ->and(Permission::query()->count())->toBe(23)
        ->and($adminRole->hasPermissionTo('core.users.manage'))->toBeTrue()
        ->and($adminRole->hasPermissionTo('core.settings.manage'))->toBeTrue()
        ->and($adminRole->hasPermissionTo('academic.master.manage'))->toBeFalse()
        ->and($adminRole->hasPermissionTo('finance.payment.record'))->toBeFalse()
        ->and($adminRole->hasPermissionTo('attendance.recap.correct'))->toBeFalse()
        ->and($adminRole->hasPermissionTo('public.cms.manage'))->toBeFalse();
});

test('cross role access returns http 403 and renders inertia forbidden page', function (): void {
    Route::middleware(['web', 'auth', 'active_user', 'role:treasurer'])
        ->get('/_test/treasurer-only', fn () => response('OK'))
        ->name('test.treasurer');

    $admin = User::factory()->withRole(InternalRole::Admin)->create();
    $student = User::factory()->withRole(InternalRole::Student)->create();
    $treasurer = User::factory()->withRole(InternalRole::Treasurer)->create();

    $this->actingAs($admin)->get('/admin')->assertRedirect('/dashboard');
    $this->actingAs($treasurer)->get('/_test/treasurer-only')->assertOk();

    $studentOnAdmin = $this->actingAs($student)->get('/admin');

    $studentOnAdmin->assertForbidden();
    $studentOnAdmin->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Forbidden')
        ->where('status', 403)
        ->where('auth.role', InternalRole::Student->value)
    );

    $inertiaVersion = app(HandleInertiaRequests::class)->version(request()) ?? '';

    $adminOnTreasurer = $this->actingAs($admin)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $inertiaVersion,
        ])
        ->get('/_test/treasurer-only');

    $adminOnTreasurer->assertForbidden();
    $adminOnTreasurer->assertHeader('X-Inertia', 'true');
    $adminOnTreasurer->assertJsonPath('component', 'Auth/Forbidden');
    $adminOnTreasurer->assertJsonPath('props.status', 403);
});

test('guests can submit password reset requests for known or unknown identifiers without user enumeration', function (): void {
    $student = User::factory()->withRole(InternalRole::Student)->create([
        'username' => '0081245901',
    ]);

    $knownResponse = $this->from('/login')->post('/password-reset-requests', [
        'identifier' => '0081245901',
        'note' => 'Lupa kata sandi akun siswa',
    ]);

    $knownResponse->assertRedirect('/login');
    $knownResponse->assertSessionHas('success');

    $this->assertDatabaseHas('password_reset_requests', [
        'identifier' => '0081245901',
        'note' => 'Lupa kata sandi akun siswa',
        'user_id' => $student->id,
        'status' => PasswordResetStatus::Pending->value,
    ]);

    $unknownResponse = $this->from('/login')->post('/password-reset-requests', [
        'identifier' => 'tidak-terdaftar@example.com',
        'note' => '',
    ]);

    $unknownResponse->assertRedirect('/login');
    $unknownResponse->assertSessionHas('success', $knownResponse->getSession()->get('success'));

    $this->assertDatabaseHas('password_reset_requests', [
        'identifier' => 'tidak-terdaftar@example.com',
        'note' => null,
        'user_id' => null,
        'status' => PasswordResetStatus::Pending->value,
    ]);
});

test('password reset request rejects invalid input without persisting data', function (): void {
    $invalidResponse = $this->from('/login')->post('/password-reset-requests', [
        'identifier' => '',
        'note' => 'Tanpa identifier',
    ]);

    $invalidResponse->assertRedirect('/login');
    $invalidResponse->assertSessionHasErrors('identifier');
    expect(PasswordResetRequest::query()->count())->toBe(0);
});

test('users can log in case-insensitively by username and trailing name periods do not double in welcome flash', function (): void {
    $user = User::factory()->withRole(InternalRole::Admin)->create([
        'name' => 'Abdul Muiz, S.Kom.',
        'username' => 'Admin.Danawarih',
        'password' => 'password123',
    ]);

    $response = $this->post('/login', [
        'identifier' => 'admin.danawarih',
        'password' => 'password123',
    ]);

    $response->assertRedirect('/dashboard');
    $response->assertSessionHas('success', 'Selamat datang kembali, Abdul Muiz, S.Kom.');
    $this->assertAuthenticatedAs($user);
});

test('non-scalar login and password reset payloads return indonesian validation messages', function (): void {
    $loginResponse = $this->from('/login')->post('/login', [
        'identifier' => ['array-payload'],
        'password' => ['array-payload'],
        'remember' => 'not-a-boolean',
    ]);

    $loginResponse->assertRedirect('/login');
    $loginResponse->assertSessionHasErrors([
        'identifier' => 'Format pengenal login tidak valid.',
        'password' => 'Format kata sandi tidak valid.',
        'remember' => 'Opsi ingat sesi tidak valid.',
    ]);

    $resetResponse = $this->from('/login')->post('/password-reset-requests', [
        'identifier' => ['array-payload'],
        'note' => ['array-note'],
    ]);

    $resetResponse->assertRedirect('/login');
    $resetResponse->assertSessionHasErrors([
        'identifier' => 'Format pengenal akun tidak valid.',
        'note' => 'Format catatan tambahan tidak valid.',
    ]);
    expect(PasswordResetRequest::query()->count())->toBe(0);
});

test('non-inertia json requests receive json 403 for inactive sessions and unauthorized roles', function (): void {
    $student = User::factory()->withRole(InternalRole::Student)->create();

    $crossRoleJson = $this->actingAs($student)->getJson('/admin');
    $crossRoleJson->assertForbidden();
    $crossRoleJson->assertJsonStructure(['message']);

    $student->update(['is_active' => false]);

    $inactiveJson = $this->actingAs($student)->getJson('/dashboard');
    $inactiveJson->assertForbidden();
    $inactiveJson->assertJsonPath(
        'message',
        'Akun Anda berstatus nonaktif. Silakan hubungi Admin atau Tata Usaha.',
    );
    $this->assertGuest();
});

test('remember me login stores remember token and sets recaller cookie', function (): void {
    $user = User::factory()->withRole(InternalRole::Teacher)->create([
        'email' => 'remember.guru@maalislamiyah.sch.id',
        'password' => 'password123',
        'remember_token' => null,
    ]);

    $response = $this->post('/login', [
        'identifier' => $user->email,
        'password' => 'password123',
        'remember' => true,
    ]);

    $response->assertRedirect('/dashboard');
    $response->assertCookie(Auth::guard('web')->getRecallerName());
    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('generic abort 403 maps to indonesian forbidden message while custom messages are preserved', function (): void {
    Route::middleware(['web', 'auth', 'active_user'])->group(function (): void {
        Route::get('/_test/abort-default', fn () => abort(403));
        Route::get('/_test/abort-custom', fn () => abort(403, 'Khusus guru piket bertugas.'));
    });

    $user = User::factory()->withRole(InternalRole::Student)->create();

    $defaultAbort = $this->actingAs($user)->get('/_test/abort-default');
    $defaultAbort->assertForbidden();
    $defaultAbort->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Forbidden')
        ->where('message', 'Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.')
    );

    $customAbort = $this->actingAs($user)->get('/_test/abort-custom');
    $customAbort->assertForbidden();
    $customAbort->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Forbidden')
        ->where('message', 'Khusus guru piket bertugas.')
    );
});

test('password reset request applies rate limiting after five attempts per minute with validation error', function (): void {
    for ($i = 1; $i <= 5; $i++) {
        $this->from('/login')->post('/password-reset-requests', [
            'identifier' => "user{$i}@example.com",
        ])->assertRedirect('/login')->assertSessionHas('success');
    }

    $blocked = $this->from('/login')->post('/password-reset-requests', [
        'identifier' => 'user6@example.com',
    ]);

    $blocked->assertRedirect('/login');
    $blocked->assertSessionHasErrors('identifier');
    expect(PasswordResetRequest::query()->count())->toBe(5);

    RateLimiter::clear('password-reset|127.0.0.1');
});
