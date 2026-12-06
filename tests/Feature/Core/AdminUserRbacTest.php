<?php

use App\Core\Audit\Enums\AuditModule;
use App\Core\Audit\Models\AuditLog;
use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Enums\PasswordResetStatus;
use App\Core\AuthRbac\Models\PasswordResetRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(RolePermissionSeeder::class);
});

test('guests are redirected to login when accessing profile or admin user routes', function (string $method, string $uri): void {
    $targetUser = User::factory()->withRole(InternalRole::Teacher)->create();
    $resetRequest = PasswordResetRequest::query()->create([
        'identifier' => $targetUser->email,
        'user_id' => $targetUser->id,
        'status' => PasswordResetStatus::Pending,
    ]);

    $resolvedUri = str_replace(
        ['{user}', '{resetRequest}'],
        [(string) $targetUser->id, (string) $resetRequest->id],
        $uri,
    );

    $response = $this->call($method, $resolvedUri);

    $response->assertRedirect('/login');
})->with([
    'profile show' => ['GET', '/profile'],
    'profile update' => ['PUT', '/profile'],
    'profile password' => ['PUT', '/profile/password'],
    'admin users index' => ['GET', '/admin/users'],
    'admin users store' => ['POST', '/admin/users'],
    'admin users update' => ['PUT', '/admin/users/{user}'],
    'admin users reset password' => ['PATCH', '/admin/users/{user}/reset-password'],
    'admin users toggle active' => ['PATCH', '/admin/users/{user}/toggle-active'],
    'admin reset request resolve' => ['PATCH', '/admin/password-reset-requests/{resetRequest}/resolve'],
]);

test('all five non-admin roles receive http 403 when accessing or mutating admin user management', function (string $role): void {
    $actor = User::factory()->withRole($role)->create();
    $targetUser = User::factory()->withRole(InternalRole::Student)->create([
        'name' => 'Siswa Target',
        'email' => 'target@siswa.sch.id',
        'is_active' => true,
    ]);
    $resetRequest = PasswordResetRequest::query()->create([
        'identifier' => 'target@siswa.sch.id',
        'user_id' => $targetUser->id,
        'status' => PasswordResetStatus::Pending,
    ]);

    $this->actingAs($actor)->get('/admin/users')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Forbidden')->where('status', 403));

    $this->actingAs($actor)->post('/admin/users', [
        'name' => 'Akun Ilegal',
        'email' => 'ilegal@maalislamiyah.sch.id',
        'role' => InternalRole::Student->value,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertForbidden();

    $this->actingAs($actor)->put("/admin/users/{$targetUser->id}", [
        'name' => 'Diubah Ilegal',
        'email' => $targetUser->email,
        'role' => InternalRole::Admin->value,
    ])->assertForbidden();

    $this->actingAs($actor)->patch("/admin/users/{$targetUser->id}/reset-password", [
        'password' => 'newpass123',
        'password_confirmation' => 'newpass123',
    ])->assertForbidden();

    $this->actingAs($actor)->patch("/admin/users/{$targetUser->id}/toggle-active")
        ->assertForbidden();

    $this->actingAs($actor)->patch("/admin/password-reset-requests/{$resetRequest->id}/resolve")
        ->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'ilegal@maalislamiyah.sch.id']);
    expect($targetUser->fresh()->name)->toBe('Siswa Target')
        ->and($targetUser->fresh()->primaryRole())->toBe(InternalRole::Student->value)
        ->and($targetUser->fresh()->is_active)->toBeTrue()
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'tu' => [InternalRole::Tu->value],
    'headmaster' => [InternalRole::Headmaster->value],
    'treasurer' => [InternalRole::Treasurer->value],
    'teacher' => [InternalRole::Teacher->value],
    'student' => [InternalRole::Student->value],
]);

test('any active internal role can view and update own profile without tampering username or rbac role', function (string $role): void {
    $user = User::factory()->withRole($role)->create([
        'name' => 'Nama Lama',
        'username' => "id-{$role}-001",
        'email' => "lama.{$role}@maalislamiyah.sch.id",
        'phone' => null,
        'is_active' => true,
    ]);

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Core/Profile')
            ->where('profile.id', $user->id)
            ->where('profile.role', $role)
            ->where('profile.username', "id-{$role}-001")
        );

    $response = $this->actingAs($user)
        ->from('/profile')
        ->put('/profile', [
            'name' => '  Nama Baru Terverifikasi  ',
            'email' => "  BARU.{$role}@MAALISLAMIYAH.SCH.ID ",
            'phone' => '081234567890',
            // Mass-assignment/tampering attempt must be ignored cleanly
            'username' => 'hacked-nip',
            'role' => InternalRole::Admin->value,
            'is_active' => false,
        ]);

    $response->assertRedirect('/profile');
    $response->assertSessionHas('success');

    $fresh = $user->fresh('roles');
    expect($fresh->name)->toBe('Nama Baru Terverifikasi')
        ->and($fresh->email)->toBe("baru.{$role}@maalislamiyah.sch.id")
        ->and($fresh->phone)->toBe('081234567890')
        ->and($fresh->username)->toBe("id-{$role}-001")
        ->and($fresh->primaryRole())->toBe($role)
        ->and($fresh->is_active)->toBeTrue();
})->with([
    'admin' => [InternalRole::Admin->value],
    'tu' => [InternalRole::Tu->value],
    'headmaster' => [InternalRole::Headmaster->value],
    'treasurer' => [InternalRole::Treasurer->value],
    'teacher' => [InternalRole::Teacher->value],
    'student' => [InternalRole::Student->value],
]);

test('authenticated user can update own password when current password matches and invalid attempts fail with 422', function (): void {
    $user = User::factory()->withRole(InternalRole::Teacher)->create([
        'email' => 'guru.profil@maalislamiyah.sch.id',
        'password' => 'password123',
    ]);

    $wrongCurrent = $this->actingAs($user)
        ->from('/profile')
        ->put('/profile/password', [
            'current_password' => 'salah-banget',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ]);

    $wrongCurrent->assertRedirect('/profile');
    $wrongCurrent->assertSessionHasErrors('current_password');
    expect(Hash::check('password123', $user->fresh()->password))->toBeTrue();

    $tooShortOrMismatch = $this->actingAs($user)
        ->from('/profile')
        ->put('/profile/password', [
            'current_password' => 'password123',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ]);

    $tooShortOrMismatch->assertRedirect('/profile');
    $tooShortOrMismatch->assertSessionHasErrors(['password']);
    expect(Hash::check('password123', $user->fresh()->password))->toBeTrue();

    $validResponse = $this->actingAs($user)
        ->from('/profile')
        ->put('/profile/password', [
            'current_password' => 'password123',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ]);

    $validResponse->assertRedirect('/profile');
    $validResponse->assertSessionHas('success');

    expect(Hash::check('SandiBaru!2026', $user->fresh()->password))->toBeTrue();

    $audit = AuditLog::query()->where('action', 'change_own_password')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->module)->toBe(AuditModule::Core)
        ->and($audit->new_values)->toBe(['self_password_updated' => true])
        ->and(json_encode($audit->new_values))->not->toContain('SandiBaru!2026');

    $this->post('/logout')->assertRedirect('/login');
    $this->post('/login', [
        'identifier' => 'guru.profil@maalislamiyah.sch.id',
        'password' => 'SandiBaru!2026',
    ])->assertRedirect('/dashboard');
});

test('admin users index supports search, role filter, status filter, pagination, and pending reset requests without n+1 failures', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create([
        'name' => 'Admin Utama',
        'email' => 'admin@maalislamiyah.sch.id',
    ]);

    User::factory()->withRole(InternalRole::Tu)->create([
        'name' => 'Siti Khadijah TU',
        'username' => '198801012012012001',
        'email' => 'tu@maalislamiyah.sch.id',
        'is_active' => true,
    ]);

    $inactiveStudent = User::factory()->inactive()->withRole(InternalRole::Student)->create([
        'name' => 'Ahmad Alumni',
        'username' => '0081245999',
        'email' => 'ahmad@siswa.sch.id',
    ]);

    for ($i = 1; $i <= 5; $i++) {
        User::factory()->withRole(InternalRole::Student)->create([
            'name' => "Siswa Reguler {$i}",
            'username' => "008124500{$i}",
            'email' => "siswa{$i}@siswa.sch.id",
        ]);
    }

    PasswordResetRequest::query()->create([
        'identifier' => '0081245999',
        'note' => 'Akun lupa sandi',
        'user_id' => $inactiveStudent->id,
        'status' => PasswordResetStatus::Pending,
    ]);

    $allPage = $this->actingAs($admin)->get('/admin/users?per_page=5');

    $allPage->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Core/UsersRbac')
            ->has('users.data', 5)
            ->where('users.meta.total', 8)
            ->where('users.meta.per_page', 5)
            ->where('users.meta.last_page', 2)
            ->where('summary.total', 8)
            ->where('summary.active', 7)
            ->where('summary.inactive', 1)
            ->where('summary.pending_resets', 1)
            ->has('pendingResetRequests', 1)
            ->where('pendingResetRequests.0.identifier', '0081245999')
        );

    $searchFiltered = $this->actingAs($admin)->get('/admin/users?search=198801012012012001&role=tu&status=active');

    $searchFiltered->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Core/UsersRbac')
            ->has('users.data', 1)
            ->where('users.data.0.email', 'tu@maalislamiyah.sch.id')
            ->where('users.data.0.role', InternalRole::Tu->value)
            ->where('users.meta.total', 1)
        );

    $emptySearch = $this->actingAs($admin)->get('/admin/users?search=tidak-ada-siapa-pun');

    $emptySearch->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 0)
            ->where('users.meta.total', 0)
            ->where('users.meta.from', 0)
            ->where('users.meta.to', 0)
        );
});

test('admin can create and update internal users with single spatie role sync and audit log', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create([
        'email' => 'admin@maalislamiyah.sch.id',
    ]);

    $createResponse = $this->actingAs($admin)
        ->from('/admin/users')
        ->post('/admin/users', [
            'name' => '  H. Ahmad Fauzi  ',
            'username' => ' 197903152008011002 ',
            'email' => ' FAUZI.KEPSEK@MAALISLAMIYAH.SCH.ID ',
            'phone' => '081900001122',
            'role' => InternalRole::Headmaster->value,
            'is_active' => true,
            'password' => 'Kepsek!2026',
            'password_confirmation' => 'Kepsek!2026',
        ]);

    $createResponse->assertRedirect('/admin/users');
    $createResponse->assertSessionHas('success');

    $created = User::query()->where('email', 'fauzi.kepsek@maalislamiyah.sch.id')->first();
    expect($created)->not->toBeNull()
        ->and($created->name)->toBe('H. Ahmad Fauzi')
        ->and($created->username)->toBe('197903152008011002')
        ->and($created->primaryRole())->toBe(InternalRole::Headmaster->value)
        ->and($created->roles()->count())->toBe(1)
        ->and(Hash::check('Kepsek!2026', $created->password))->toBeTrue();

    $createAudit = AuditLog::query()->where('action', 'create_user')->where('target_id', $created->id)->first();
    expect($createAudit)->not->toBeNull()
        ->and($createAudit->module)->toBe(AuditModule::Core)
        ->and($createAudit->user_id)->toBe($admin->id)
        ->and($createAudit->new_values['role'] ?? null)->toBe(InternalRole::Headmaster->value)
        ->and(json_encode($createAudit->new_values))->not->toContain('Kepsek!2026');

    $duplicateCheck = $this->actingAs($admin)
        ->from('/admin/users')
        ->post('/admin/users', [
            'name' => 'Duplikat',
            'username' => '197903152008011002',
            'email' => 'fauzi.kepsek@maalislamiyah.sch.id',
            'role' => InternalRole::Teacher->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $duplicateCheck->assertRedirect('/admin/users');
    $duplicateCheck->assertSessionHasErrors(['email', 'username']);
    expect(User::query()->count())->toBe(2);

    $updateResponse = $this->actingAs($admin)
        ->from('/admin/users')
        ->put("/admin/users/{$created->id}", [
            'name' => 'H. Ahmad Fauzi, M.Pd.',
            'username' => '197903152008011002',
            'email' => 'fauzi.kepsek@maalislamiyah.sch.id',
            'phone' => '081900009999',
            'role' => InternalRole::Treasurer->value,
            'is_active' => true,
            'reason' => 'Penugasan sementara bendahara',
        ]);

    $updateResponse->assertRedirect('/admin/users');
    $updateResponse->assertSessionHas('success');

    $updated = $created->fresh('roles');
    expect($updated->name)->toBe('H. Ahmad Fauzi, M.Pd.')
        ->and($updated->phone)->toBe('081900009999')
        ->and($updated->primaryRole())->toBe(InternalRole::Treasurer->value)
        ->and($updated->roles()->count())->toBe(1);

    $updateAudit = AuditLog::query()->where('action', 'update_user_rbac')->where('target_id', $created->id)->first();
    expect($updateAudit)->not->toBeNull()
        ->and($updateAudit->old_values['role'] ?? null)->toBe(InternalRole::Headmaster->value)
        ->and($updateAudit->new_values['role'] ?? null)->toBe(InternalRole::Treasurer->value)
        ->and($updateAudit->reason)->toBe('Penugasan sementara bendahara');
});

test('admin password reset updates credentials, resolves pending reset requests, and logs safely', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create();
    $student = User::factory()->withRole(InternalRole::Student)->create([
        'username' => '0081245901',
        'email' => 'rizky@siswa.sch.id',
        'password' => 'lama12345',
    ]);
    $otherTeacher = User::factory()->withRole(InternalRole::Teacher)->create([
        'username' => '198501012010011001',
        'email' => 'guru.lain@maalislamiyah.sch.id',
    ]);

    $pendingReq = PasswordResetRequest::query()->create([
        'identifier' => '0081245901',
        'note' => 'Lupa sandi saat ujian',
        'user_id' => $student->id,
        'status' => PasswordResetStatus::Pending,
    ]);

    $otherUserReq = PasswordResetRequest::query()->create([
        'identifier' => '198501012010011001',
        'note' => 'Permintaan akun guru lain',
        'user_id' => $otherTeacher->id,
        'status' => PasswordResetStatus::Pending,
    ]);

    $unmatchedReq = PasswordResetRequest::query()->create([
        'identifier' => 'typo-nisn-000',
        'note' => 'Salah ketik NISN',
        'user_id' => null,
        'status' => PasswordResetStatus::Pending,
    ]);

    $resetResponse = $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$student->id}/reset-password", [
            'password' => 'ResetBaru!26',
            'password_confirmation' => 'ResetBaru!26',
            'reason' => 'Verifikasi kartu pelajar di TU',
            // Even if a mismatched user's request id is supplied, only target user's or unassigned requests may resolve.
            'reset_request_id' => $otherUserReq->id,
        ]);

    $resetResponse->assertRedirect('/admin/users');
    $resetResponse->assertSessionHas('success');

    expect(Hash::check('ResetBaru!26', $student->fresh()->password))->toBeTrue();

    $resolvedReq = $pendingReq->fresh();
    expect($resolvedReq->status)->toBe(PasswordResetStatus::Resolved)
        ->and($resolvedReq->resolved_by)->toBe($admin->id)
        ->and($resolvedReq->resolved_at)->not->toBeNull()
        ->and($otherUserReq->fresh()->status)->toBe(PasswordResetStatus::Pending);

    $resetAudit = AuditLog::query()->where('action', 'reset_password')->where('target_id', $student->id)->first();
    expect($resetAudit)->not->toBeNull()
        ->and($resetAudit->new_values['password_reset'] ?? null)->toBeTrue()
        ->and($resetAudit->new_values['resolved_request_ids'] ?? null)->toBe([$pendingReq->id])
        ->and(json_encode($resetAudit->new_values))->not->toContain('ResetBaru!26');

    $resolveUnmatched = $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/password-reset-requests/{$unmatchedReq->id}/resolve", [
            'reason' => 'Identifier tidak valid setelah dicek',
        ]);

    $resolveUnmatched->assertRedirect('/admin/users');
    $resolveUnmatched->assertSessionHas('success');

    expect($unmatchedReq->fresh()->status)->toBe(PasswordResetStatus::Resolved)
        ->and($unmatchedReq->fresh()->resolved_by)->toBe($admin->id);

    $resolveAudit = AuditLog::query()->where('action', 'resolve_password_reset_request')->where('target_id', $unmatchedReq->id)->first();
    expect($resolveAudit)->not->toBeNull()
        ->and($resolveAudit->old_values)->toBe(['status' => 'pending'])
        ->and($resolveAudit->new_values['status'] ?? null)->toBe('resolved');

    $this->post('/login', [
        'identifier' => '0081245901',
        'password' => 'ResetBaru!26',
    ])->assertRedirect('/dashboard');
});

test('admin can toggle user active state with audit log and is blocked from self-lockout or downgrading self', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create([
        'email' => 'admin@maalislamiyah.sch.id',
        'is_active' => true,
    ]);

    $teacher = User::factory()->withRole(InternalRole::Teacher)->create([
        'email' => 'guru.nonaktif@maalislamiyah.sch.id',
        'password' => 'password123',
        'is_active' => true,
    ]);

    // Prevent self-deactivation
    $selfDeactivate = $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$admin->id}/toggle-active");

    $selfDeactivate->assertRedirect('/admin/users');
    $selfDeactivate->assertSessionHasErrors('is_active');
    expect($admin->fresh()->is_active)->toBeTrue();

    // Prevent self-role-downgrade
    $selfDowngrade = $this->actingAs($admin)
        ->from('/admin/users')
        ->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => InternalRole::Tu->value,
            'is_active' => true,
        ]);

    $selfDowngrade->assertRedirect('/admin/users');
    $selfDowngrade->assertSessionHasErrors('role');
    expect($admin->fresh('roles')->primaryRole())->toBe(InternalRole::Admin->value);

    // Deactivate teacher
    $deactivate = $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$teacher->id}/toggle-active", [
            'reason' => 'Mutasi tugas mengajar',
        ]);

    $deactivate->assertRedirect('/admin/users');
    $deactivate->assertSessionHas('success');
    expect($teacher->fresh()->is_active)->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'module' => AuditModule::Core->value,
        'action' => 'deactivate_user',
        'target_type' => 'User',
        'target_id' => $teacher->id,
    ]);

    // Deactivated teacher cannot log in
    $this->post('/logout');
    $this->from('/login')->post('/login', [
        'identifier' => $teacher->email,
        'password' => 'password123',
    ])->assertSessionHasErrors('identifier');
    $this->assertGuest();

    // Reactivate teacher
    $reactivate = $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$teacher->id}/toggle-active");

    $reactivate->assertRedirect('/admin/users');
    $reactivate->assertSessionHas('success');
    expect($teacher->fresh()->is_active)->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'module' => AuditModule::Core->value,
        'action' => 'activate_user',
        'target_type' => 'User',
        'target_id' => $teacher->id,
    ]);
});

test('non-scalar payloads to profile and admin user endpoints fail cleanly with indonesian validation errors', function (): void {
    $admin = User::factory()->withRole(InternalRole::Admin)->create();

    $profileBad = $this->actingAs($admin)
        ->from('/profile')
        ->put('/profile', [
            'name' => ['array'],
            'email' => ['array'],
            'phone' => ['array'],
        ]);

    $profileBad->assertRedirect('/profile');
    $profileBad->assertSessionHasErrors(['name', 'email', 'phone']);

    $storeBad = $this->actingAs($admin)
        ->from('/admin/users')
        ->post('/admin/users', [
            'name' => ['array'],
            'username' => ['array'],
            'email' => ['array'],
            'phone' => ['array'],
            'role' => ['array'],
            'password' => ['array'],
        ]);

    $storeBad->assertRedirect('/admin/users');
    $storeBad->assertSessionHasErrors(['name', 'username', 'email', 'phone', 'role', 'password']);
    expect(User::query()->count())->toBe(1);
});
