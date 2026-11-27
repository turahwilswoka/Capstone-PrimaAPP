<?php

namespace App\Policies;

use App\Models\Karyawan;
use App\Models\QrDinas;

class QrDinasPolicy
{
    /** HR dapat melihat dan mencabut semua QR; PIC hanya QR yang ia terbitkan. */
    public function kelola(Karyawan $user, QrDinas $qr): bool
    {
        return $user->isHr() || ($user->isPic() && $qr->id_pembuat === $user->getKey());
    }
}
