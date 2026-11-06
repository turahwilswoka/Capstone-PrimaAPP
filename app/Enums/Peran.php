<?php

namespace App\Enums;

enum Peran: string
{
    case Karyawan = 'karyawan';
    case Pic = 'pic';
    case Hr = 'hr';

    public function label(): string
    {
        return match ($this) {
            self::Karyawan => 'Karyawan',
            self::Pic => 'PIC',
            self::Hr => 'Admin HR',
        };
    }
}
