<?php

use App\Core\Audit\AuditLogger;
use App\Core\Audit\Enums\AuditModule;
use App\Core\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('it records an immutable audit log entry with enum module json snapshots and actor', function (): void {
    $actor = User::factory()->create();
    $this->actingAs($actor);

    $log = AuditLogger::record(
        module: AuditModule::Finance,
        action: 'bill.mark_paid',
        targetType: 'student_bill',
        targetId: 42,
        oldValues: ['status' => 'unpaid', 'paid_amount' => 0],
        newValues: ['status' => 'paid', 'paid_amount' => 150000],
        reason: '  Pembayaran tunai loket TU  ',
        ipAddress: '10.10.1.25',
    );

    expect($log)->toBeInstanceOf(AuditLog::class)
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->user->is($actor))->toBeTrue()
        ->and($log->module)->toBe(AuditModule::Finance)
        ->and($log->action)->toBe('bill.mark_paid')
        ->and($log->target_type)->toBe('student_bill')
        ->and($log->target_id)->toBe(42)
        ->and($log->old_values)->toBe(['status' => 'unpaid', 'paid_amount' => 0])
        ->and($log->new_values)->toBe(['status' => 'paid', 'paid_amount' => 150000])
        ->and($log->reason)->toBe('Pembayaran tunai loket TU')
        ->and($log->ip_address)->toBe('10.10.1.25')
        ->and($log->created_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'id' => $log->id,
        'user_id' => $actor->id,
        'module' => 'finance',
        'action' => 'bill.mark_paid',
        'target_type' => 'student_bill',
        'target_id' => 42,
        'reason' => 'Pembayaran tunai loket TU',
        'ip_address' => '10.10.1.25',
    ]);
});

test('it accepts string module normalizes blank or oversized reasons and handles non numeric target id', function (): void {
    $blankReasonLog = AuditLogger::record(
        module: 'core',
        action: '  settings.update  ',
        targetType: '  school_setting  ',
        targetId: 'school_latitude',
        reason: '   ',
    );

    expect($blankReasonLog->module)->toBe(AuditModule::Core)
        ->and($blankReasonLog->action)->toBe('settings.update')
        ->and($blankReasonLog->target_type)->toBe('school_setting')
        ->and($blankReasonLog->target_id)->toBeNull()
        ->and($blankReasonLog->reason)->toBeNull();

    $longReason = str_repeat('a', 300);
    $truncatedLog = AuditLogger::record(
        module: AuditModule::Attendance,
        action: 'attendance.override',
        targetType: 'daily_attendance',
        targetId: '108',
        reason: $longReason,
    );

    expect($truncatedLog->target_id)->toBe(108)
        ->and(mb_strlen((string) $truncatedLog->reason))->toBe(255);
});

test('it rejects unknown audit module names', function (): void {
    expect(fn (): AuditLog => AuditLogger::record(
        module: 'unknown_module',
        action: 'invalid.action',
        targetType: 'none',
    ))->toThrow(ValueError::class);
});

test('it rolls back audit log entry when enclosing database transaction fails', function (): void {
    try {
        DB::transaction(function (): void {
            AuditLogger::record(
                module: AuditModule::Core,
                action: 'settings.geofence_update',
                targetType: 'school_setting',
                newValues: ['geofence_radius_meters' => '250'],
            );

            throw new RuntimeException('Simulated transaction failure');
        });
    } catch (RuntimeException) {
        // Expected rollback path
    }

    expect(AuditLog::query()->count())->toBe(0);
});

test('audit module enum defines expected cases and non empty labels', function (): void {
    $values = array_map(
        static fn (AuditModule $module): string => $module->value,
        AuditModule::cases(),
    );

    expect($values)->toBe(['core', 'academic', 'attendance', 'finance', 'public']);

    foreach (AuditModule::cases() as $module) {
        expect($module->label())->toBeString()->not->toBeEmpty();
    }
});

test('it resolves non negative integer target ids and captures request ip fallback automatically', function (): void {
    $originalRequest = app('request');
    app()->instance('request', Request::create('/admin/settings', 'POST', server: ['REMOTE_ADDR' => '172.16.8.99']));

    try {
        $zeroLog = AuditLogger::record(
            module: AuditModule::Core,
            action: 'target.zero',
            targetType: 'school_setting',
            targetId: '0',
        );

        $negativeIntLog = AuditLogger::record(
            module: AuditModule::Core,
            action: 'target.negative_int',
            targetType: 'school_setting',
            targetId: -5,
        );

        $decimalStringLog = AuditLogger::record(
            module: AuditModule::Core,
            action: 'target.decimal',
            targetType: 'school_setting',
            targetId: '12.5',
        );

        $scientificLog = AuditLogger::record(
            module: AuditModule::Core,
            action: 'target.scientific',
            targetType: 'school_setting',
            targetId: '1e3',
        );

        expect($zeroLog->target_id)->toBe(0)
            ->and($zeroLog->ip_address)->toBe('172.16.8.99')
            ->and($negativeIntLog->target_id)->toBeNull()
            ->and($decimalStringLog->target_id)->toBeNull()
            ->and($scientificLog->target_id)->toBeNull();
    } finally {
        app()->instance('request', $originalRequest);
    }
});

test('audit log model enforces orm immutability against updates and deletes', function (): void {
    $log = AuditLogger::record(
        module: AuditModule::Finance,
        action: 'bill.correction',
        targetType: 'student_bill',
        targetId: 77,
        reason: 'Koreksi salah input nominal',
    );

    expect(fn (): bool => $log->update(['reason' => 'Tampered reason']))
        ->toThrow(LogicException::class);

    expect(fn (): ?bool => $log->delete())
        ->toThrow(LogicException::class);

    $this->assertDatabaseHas('audit_logs', [
        'id' => $log->id,
        'reason' => 'Koreksi salah input nominal',
    ]);
});

test('it rejects empty action or target type and truncates long fields to mysql column limits', function (): void {
    expect(fn (): AuditLog => AuditLogger::record(
        module: AuditModule::Core,
        action: '   ',
        targetType: 'school_setting',
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): AuditLog => AuditLogger::record(
        module: AuditModule::Core,
        action: 'settings.update',
        targetType: '   ',
    ))->toThrow(InvalidArgumentException::class);

    $actor = User::factory()->create();

    $log = AuditLogger::record(
        module: AuditModule::Core,
        action: str_repeat('a', 120),
        targetType: str_repeat('t', 120),
        userId: $actor->id,
        ipAddress: str_repeat('9', 60),
    );

    expect(mb_strlen($log->action))->toBe(80)
        ->and(mb_strlen($log->target_type))->toBe(80)
        ->and(mb_strlen((string) $log->ip_address))->toBe(45)
        ->and($actor->auditLogs()->count())->toBe(1);
});
