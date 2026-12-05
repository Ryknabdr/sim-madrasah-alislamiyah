<?php

namespace App\Core\Audit;

use App\Core\Audit\Enums\AuditModule;
use App\Core\Audit\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class AuditLogger
{
    private const MAX_ACTION_LENGTH = 80;

    private const MAX_TARGET_TYPE_LENGTH = 80;

    private const MAX_REASON_LENGTH = 255;

    private const MAX_IP_LENGTH = 45;

    /**
     * Record an immutable audit trail entry. Call inside DB::transaction() for sensitive mutations.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        AuditModule|string $module,
        string $action,
        string $targetType,
        int|string|null $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?int $userId = null,
        ?string $ipAddress = null,
    ): AuditLog {
        $resolvedModule = $module instanceof AuditModule ? $module : AuditModule::from($module);
        $resolvedAction = self::normalizeRequiredString($action, self::MAX_ACTION_LENGTH, 'action');
        $resolvedTargetType = self::normalizeRequiredString($targetType, self::MAX_TARGET_TYPE_LENGTH, 'target_type');
        $resolvedUserId = $userId ?? Auth::id();
        $resolvedIp = self::normalizeIpAddress(
            $ipAddress ?? (app()->bound('request') ? request()->ip() : null),
        );

        $trimmedReason = $reason !== null ? trim($reason) : null;
        if ($trimmedReason === '') {
            $trimmedReason = null;
        } elseif ($trimmedReason !== null) {
            $trimmedReason = mb_substr($trimmedReason, 0, self::MAX_REASON_LENGTH);
        }

        return AuditLog::query()->create([
            'user_id' => $resolvedUserId,
            'module' => $resolvedModule,
            'action' => $resolvedAction,
            'target_type' => $resolvedTargetType,
            'target_id' => self::resolveTargetId($targetId),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $trimmedReason,
            'ip_address' => $resolvedIp,
        ]);
    }

    private static function normalizeRequiredString(string $value, int $maxLength, string $fieldName): string
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException("Parameter audit {$fieldName} tidak boleh kosong.");
        }

        return mb_substr($trimmed, 0, $maxLength);
    }

    private static function normalizeIpAddress(?string $ipAddress): ?string
    {
        if ($ipAddress === null) {
            return null;
        }

        $trimmed = trim($ipAddress);

        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, self::MAX_IP_LENGTH);
    }

    private static function resolveTargetId(int|string|null $targetId): ?int
    {
        if ($targetId === null) {
            return null;
        }

        if (is_int($targetId)) {
            return $targetId >= 0 ? $targetId : null;
        }

        $trimmed = trim($targetId);

        if ($trimmed === '') {
            return null;
        }

        $filtered = filter_var($trimmed, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);

        return $filtered === false ? null : $filtered;
    }
}
