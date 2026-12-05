<?php

namespace App\Core\Settings\Enums;

enum SettingGroup: string
{
    case Profile = 'profile';
    case Geofencing = 'geofencing';
    case Attendance = 'attendance';

    public function label(): string
    {
        return match ($this) {
            self::Profile => 'Profil Madrasah',
            self::Geofencing => 'Geofencing GPS',
            self::Attendance => 'Jam Operasional Presensi',
        };
    }
}
