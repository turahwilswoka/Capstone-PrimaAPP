<?php

namespace App\Enums;

enum JenisPresensi: string
{
    case Masuk = 'masuk';
    case Pulang = 'pulang';

    public function label(): string
    {
        return $this === self::Masuk ? 'Presensi Masuk' : 'Presensi Pulang';
    }
}
