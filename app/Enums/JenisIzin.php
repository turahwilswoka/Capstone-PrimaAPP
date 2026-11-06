<?php

namespace App\Enums;

enum JenisIzin: string
{
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Cuti = 'cuti';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function prefiks(): string
    {
        return match ($this) {
            self::Izin => 'IZN',
            self::Sakit => 'SKT',
            self::Cuti => 'CUT',
        };
    }
}
