<?php

namespace App\Policies;

use App\Enums\StatusPengajuan as Status;
use App\Models\Karyawan;
use App\Models\PengajuanDinas;

class DinasPolicy
{
    /** HR melihat semua; PIC melihat dinas yang ia ajukan dan dinas anggota timnya. */
    public function lihat(Karyawan $user, PengajuanDinas $dinas): bool
    {
        $dinas->loadMissing('karyawan');

        return $user->isHr() || $dinas->id_pengaju === $user->getKey() || $user->atasanDari($dinas->karyawan);
    }

    public function ubah(Karyawan $user, PengajuanDinas $dinas): bool
    {
        return $dinas->id_pengaju === $user->getKey() && $dinas->status->dapatDiubahPemilik();
    }

    /** Hanya HR yang memutus, dan hanya saat menunggu keputusannya. */
    public function putuskan(Karyawan $user, PengajuanDinas $dinas): bool
    {
        return $user->isHr() && $dinas->status === Status::MenungguHr;
    }

    /** QR diterbitkan penanggung dinas karyawan itu setelah disetujui HR. Periode yang berakhir ditolak di service dengan pesan jelas. */
    public function terbitkanQr(Karyawan $user, PengajuanDinas $dinas): bool
    {
        $dinas->loadMissing('karyawan');

        return $dinas->status === Status::Disetujui && $user->penanggungDinasDari($dinas->karyawan);
    }
}
