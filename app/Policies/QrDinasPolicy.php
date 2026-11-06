<?php

namespace App\Policies;

use App\Models\Karyawan;
use App\Models\QrDinas;

class QrDinasPolicy
{
    public function buatUntuk(Karyawan $user, Karyawan $karyawan): bool
    {
        return $user->atasanDari($karyawan);
    }

    public function kelola(Karyawan $user, QrDinas $qr): bool
    {
        return $user->isPic() && $qr->id_pembuat === $user->getKey();
    }
}
