<?php

namespace App\Enums;

enum JenisTujuan: string
{
    case LuarKota = 'luar_kota';
    case LuarNegeri = 'luar_negeri';

    public function label(): string
    {
        return $this === self::LuarKota ? 'luar kota' : 'luar negeri';
    }
}
