<?php

namespace App\Core\AuthRbac\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Audit\Enums\AuditModule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateProfileAction
{
    /**
     * Update editable personal contact information without mutating RBAC roles or username identifiers.
     *
     * @param  array{name: string, email: string, phone: string|null}  $data
     */
    public function updateDetails(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            return $user->fresh() ?? $user;
        });
    }

    /**
     * Replace the authenticated user's password and record an audit trail without password values.
     */
    public function updatePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->forceFill([
                'password' => $newPassword,
            ])->setRememberToken(Str::random(60));

            $user->save();

            AuditLogger::record(
                module: AuditModule::Core,
                action: 'change_own_password',
                targetType: 'User',
                targetId: $user->id,
                oldValues: null,
                newValues: ['self_password_updated' => true],
                reason: 'Pengguna mengganti kata sandi pribadi.',
                userId: $user->id,
            );
        });
    }
}
