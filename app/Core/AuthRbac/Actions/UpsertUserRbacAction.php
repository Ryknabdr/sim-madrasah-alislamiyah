<?php

namespace App\Core\AuthRbac\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Audit\Enums\AuditModule;
use App\Core\AuthRbac\Enums\InternalRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertUserRbacAction
{
    /**
     * Create a new internal user with a strict single Spatie role and atomic audit log.
     *
     * @param  array{
     *     name: string,
     *     username?: string|null,
     *     email: string,
     *     phone?: string|null,
     *     role: string,
     *     is_active?: bool,
     *     password: string,
     * }  $data
     */
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $isActive = (bool) ($data['is_active'] ?? true);

            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $isActive,
            ]);

            $user->syncRoles([$data['role']]);

            AuditLogger::record(
                module: AuditModule::Core,
                action: 'create_user',
                targetType: 'User',
                targetId: $user->id,
                oldValues: null,
                newValues: [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $data['role'],
                    'is_active' => $user->is_active,
                ],
                reason: 'Penambahan akun pengguna internal oleh Admin.',
                userId: $actor->id,
            );

            return $user->fresh('roles:id,name') ?? $user;
        });
    }

    /**
     * Update user profile fields, synchronize single RBAC role, and record old/new audit values.
     *
     * @param  array{
     *     name: string,
     *     username?: string|null,
     *     email: string,
     *     phone?: string|null,
     *     role: string,
     *     is_active?: bool,
     *     reason?: string|null,
     * }  $data
     */
    public function update(User $targetUser, array $data, User $actor): User
    {
        $targetUser->loadMissing('roles:id,name');
        $previousRole = $targetUser->primaryRole();
        $nextIsActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $targetUser->is_active;

        $this->guardAdminIntegrity($targetUser, $actor, $data['role'], $nextIsActive);

        return DB::transaction(function () use ($targetUser, $data, $actor, $previousRole, $nextIsActive): User {
            $oldValues = [
                'name' => $targetUser->name,
                'username' => $targetUser->username,
                'email' => $targetUser->email,
                'phone' => $targetUser->phone,
                'role' => $previousRole,
                'is_active' => $targetUser->is_active,
            ];

            $targetUser->update([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $nextIsActive,
            ]);

            if ($previousRole !== $data['role']) {
                $targetUser->syncRoles([$data['role']]);
            }

            $newValues = [
                'name' => $targetUser->name,
                'username' => $targetUser->username,
                'email' => $targetUser->email,
                'phone' => $targetUser->phone,
                'role' => $data['role'],
                'is_active' => $targetUser->is_active,
            ];

            AuditLogger::record(
                module: AuditModule::Core,
                action: 'update_user_rbac',
                targetType: 'User',
                targetId: $targetUser->id,
                oldValues: $oldValues,
                newValues: $newValues,
                reason: $data['reason'] ?? 'Pembaruan data akun dan peran RBAC oleh Admin.',
                userId: $actor->id,
            );

            return $targetUser->fresh('roles:id,name') ?? $targetUser;
        });
    }

    /**
     * Toggle active/inactive account status with self-lockout and last-admin protection.
     */
    public function toggleActive(User $targetUser, User $actor, ?string $reason = null): User
    {
        $targetUser->loadMissing('roles:id,name');
        $currentRole = $targetUser->primaryRole() ?? InternalRole::Student->value;
        $nextIsActive = ! $targetUser->is_active;

        $this->guardAdminIntegrity($targetUser, $actor, $currentRole, $nextIsActive);

        return DB::transaction(function () use ($targetUser, $actor, $nextIsActive, $reason): User {
            $previousActive = $targetUser->is_active;

            $targetUser->forceFill([
                'is_active' => $nextIsActive,
            ])->save();

            AuditLogger::record(
                module: AuditModule::Core,
                action: $nextIsActive ? 'activate_user' : 'deactivate_user',
                targetType: 'User',
                targetId: $targetUser->id,
                oldValues: ['is_active' => $previousActive],
                newValues: ['is_active' => $nextIsActive],
                reason: $reason ?? ($nextIsActive
                    ? 'Pengaktifan kembali akun pengguna oleh Admin.'
                    : 'Penonaktifan akun pengguna oleh Admin.'),
                userId: $actor->id,
            );

            return $targetUser->fresh('roles:id,name') ?? $targetUser;
        });
    }

    private function guardAdminIntegrity(User $targetUser, User $actor, string $nextRole, bool $nextIsActive): void
    {
        $isSelf = $targetUser->is($actor);

        if ($isSelf && ! $nextIsActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan.',
            ]);
        }

        if ($isSelf && $nextRole !== InternalRole::Admin->value) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menurunkan peran Admin pada akun yang sedang digunakan.',
            ]);
        }

        $wasActiveAdmin = $targetUser->is_active && $targetUser->primaryRole() === InternalRole::Admin->value;
        $willRemainActiveAdmin = $nextIsActive && $nextRole === InternalRole::Admin->value;

        if ($wasActiveAdmin && ! $willRemainActiveAdmin) {
            $otherActiveAdmins = User::role(InternalRole::Admin->value)
                ->where('is_active', true)
                ->whereKeyNot($targetUser->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw ValidationException::withMessages([
                    'role' => 'Sistem wajib memiliki minimal satu akun Admin yang berstatus aktif.',
                ]);
            }
        }
    }
}
