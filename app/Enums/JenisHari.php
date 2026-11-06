<?php

namespace App\Enums;

enum JenisHari: string
{
    case HariKerja = 'hari_kerja';
    case HariLibur = 'hari_libur';

    public function label(): string
    {
        return $this === self::HariKerja ? 'Hari kerja' : 'Hari libur';
    }
}
