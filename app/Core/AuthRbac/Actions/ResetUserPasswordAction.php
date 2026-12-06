<?php

namespace App\Core\AuthRbac\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Audit\Enums\AuditModule;
use App\Core\AuthRbac\Enums\PasswordResetStatus;
use App\Core\AuthRbac\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetUserPasswordAction
{
    /**
     * Reset a target user's password, mark pending help requests resolved, and log audit trail safely.
     */
    public function handle(
        User $targetUser,
        string $newPassword,
        User $actor,
        ?string $reason = null,
        ?int $resetRequestId = null,
    ): int {
        return DB::transaction(function () use ($targetUser, $newPassword, $actor, $reason, $resetRequestId): int {
            $targetUser->forceFill([
                'password' => $newPassword,
            ])->setRememberToken(Str::random(60));

            $targetUser->save();

            $pendingRequests = PasswordResetRequest::query()
                ->where('status', PasswordResetStatus::Pending)
                ->where(function ($query) use ($targetUser, $resetRequestId): void {
                    $query->where('user_id', $targetUser->id);

                    if ($resetRequestId !== null) {
                        $query->orWhere(function ($unassignedQuery) use ($resetRequestId): void {
                            $unassignedQuery->whereKey($resetRequestId)->whereNull('user_id');
                        });
                    }
                })
                ->get();

            $resolvedIds = [];
            $resolvedAt = now();

            foreach ($pendingRequests as $pendingRequest) {
                $pendingRequest->forceFill([
                    'user_id' => $pendingRequest->user_id ?? $targetUser->id,
                    'status' => PasswordResetStatus::Resolved,
                    'resolved_by' => $actor->id,
                    'resolved_at' => $resolvedAt,
                ])->save();

                $resolvedIds[] = $pendingRequest->id;
            }

            AuditLogger::record(
                module: AuditModule::Core,
                action: 'reset_password',
                targetType: 'User',
                targetId: $targetUser->id,
                oldValues: null,
                newValues: [
                    'password_reset' => true,
                    'resolved_request_ids' => $resolvedIds,
                ],
                reason: $reason ?? 'Reset kata sandi sementara pengguna oleh Admin.',
                userId: $actor->id,
            );

            return count($resolvedIds);
        });
    }

    /**
     * Mark a standalone password reset request resolved (for unmatched/typo identifiers).
     */
    public function resolvePendingRequest(
        PasswordResetRequest $resetRequest,
        User $actor,
        ?string $reason = null,
    ): PasswordResetRequest {
        if ($resetRequest->status === PasswordResetStatus::Resolved) {
            throw ValidationException::withMessages([
                'request' => 'Permintaan bantuan kata sandi ini sudah ditandai selesai sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($resetRequest, $actor, $reason): PasswordResetRequest {
            $resetRequest->forceFill([
                'status' => PasswordResetStatus::Resolved,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            AuditLogger::record(
                module: AuditModule::Core,
                action: 'resolve_password_reset_request',
                targetType: 'PasswordResetRequest',
                targetId: $resetRequest->id,
                oldValues: ['status' => PasswordResetStatus::Pending->value],
                newValues: [
                    'status' => PasswordResetStatus::Resolved->value,
                    'identifier' => $resetRequest->identifier,
                ],
                reason: $reason ?? 'Permintaan reset sandi ditandai selesai oleh Admin.',
                userId: $actor->id,
            );

            return $resetRequest->fresh() ?? $resetRequest;
        });
    }
}
