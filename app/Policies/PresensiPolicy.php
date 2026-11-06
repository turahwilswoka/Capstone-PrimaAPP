<?php

namespace App\Policies;

use App\Models\Karyawan;
use App\Models\Presensi;

class PresensiPolicy
{
    public function lihatFoto(Karyawan $user, Presensi $presensi): bool
    {
        return $user->isHr() || $presensi->id_karyawan === $user->getKey() || $user->atasanDari($presensi->karyawan);
    }
}
