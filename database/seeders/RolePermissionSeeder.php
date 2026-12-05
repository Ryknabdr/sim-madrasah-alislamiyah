<?php

namespace Database\Seeders;

use App\Core\AuthRbac\Enums\InternalRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Official granular permissions per module aligned with docs/03-architecture/auth-and-rbac.md.
     *
     * @var list<string>
     */
    private const PERMISSIONS = [
        'core.users.manage',
        'core.settings.manage',
        'core.profile.update',
        'academic.master.manage',
        'academic.schedule.manage',
        'academic.schedule.view',
        'academic.qr.manage',
        'attendance.daily.submit',
        'attendance.piket.scan',
        'attendance.piket.manual_leave',
        'attendance.lesson.submit',
        'attendance.history.view',
        'attendance.recap.view',
        'attendance.recap.correct',
        'attendance.recap.export',
        'finance.fee_type.manage',
        'finance.bill.generate',
        'finance.payment.record',
        'finance.payment.correct',
        'finance.report.view',
        'finance.report.export',
        'finance.portal.view',
        'public.cms.manage',
    ];

    /**
     * Strict 1-role permission mapping without super-admin bypass.
     *
     * @var array<string, list<string>>
     */
    private const ROLE_PERMISSIONS = [
        InternalRole::Admin->value => [
            'core.users.manage',
            'core.settings.manage',
            'core.profile.update',
        ],
        InternalRole::Tu->value => [
            'core.profile.update',
            'academic.master.manage',
            'academic.schedule.manage',
            'academic.qr.manage',
            'attendance.recap.view',
            'attendance.recap.correct',
            'attendance.recap.export',
            'public.cms.manage',
        ],
        InternalRole::Headmaster->value => [
            'core.profile.update',
            'attendance.recap.view',
            'attendance.recap.export',
            'finance.report.view',
            'finance.report.export',
        ],
        InternalRole::Treasurer->value => [
            'core.profile.update',
            'finance.fee_type.manage',
            'finance.bill.generate',
            'finance.payment.record',
            'finance.payment.correct',
            'finance.report.view',
            'finance.report.export',
        ],
        InternalRole::Teacher->value => [
            'core.profile.update',
            'academic.schedule.view',
            'attendance.daily.submit',
            'attendance.piket.scan',
            'attendance.piket.manual_leave',
            'attendance.lesson.submit',
            'attendance.history.view',
        ],
        InternalRole::Student->value => [
            'core.profile.update',
            'academic.schedule.view',
            'attendance.daily.submit',
            'attendance.history.view',
            'finance.portal.view',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
