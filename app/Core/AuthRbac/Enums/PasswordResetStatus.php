<?php

namespace App\Core\AuthRbac\Enums;

enum PasswordResetStatus: string
{
    case Pending = 'pending';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Resolved => 'Selesai',
        };
    }
}
