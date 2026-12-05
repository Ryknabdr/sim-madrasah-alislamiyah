<?php

namespace App\Core\AuthRbac\Enums;

enum InternalRole: string
{
    case Admin = 'admin';
    case Tu = 'tu';
    case Headmaster = 'headmaster';
    case Treasurer = 'treasurer';
    case Teacher = 'teacher';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Tu => 'Tata Usaha',
            self::Headmaster => 'Kepala Madrasah',
            self::Treasurer => 'Bendahara',
            self::Teacher => 'Guru',
            self::Student => 'Siswa / Wali',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
