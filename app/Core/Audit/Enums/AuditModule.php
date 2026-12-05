<?php

namespace App\Core\Audit\Enums;

enum AuditModule: string
{
    case Core = 'core';
    case Academic = 'academic';
    case Attendance = 'attendance';
    case Finance = 'finance';
    case Public = 'public';

    public function label(): string
    {
        return match ($this) {
            self::Core => 'Shared Core',
            self::Academic => 'Manajemen Akademik',
            self::Attendance => 'Presensi & Geofencing',
            self::Finance => 'Keuangan Simpel',
            self::Public => 'Website Publik',
        };
    }
}
