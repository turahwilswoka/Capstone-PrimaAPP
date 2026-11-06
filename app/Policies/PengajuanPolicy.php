<?php

namespace App\Policies;

use App\Enums\StatusPengajuan as Status;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;

class PengajuanPolicy
{
    public function lihat(Karyawan $user, PengajuanLembur|PengajuanIzin $p): bool
    {
        return $user->isHr() || $p->id_karyawan === $user->getKey() || $user->atasanDari($p->karyawan);
    }

    public function ubah(Karyawan $user, PengajuanLembur|PengajuanIzin $p): bool
    {
        return $p->id_karyawan === $user->getKey() && $p->status->dapatDiubahPemilik();
    }

    public function putuskan(Karyawan $user, PengajuanLembur|PengajuanIzin $p): bool
    {
        return ($p->status === Status::MenungguPic && $user->atasanDari($p->karyawan))
            || ($p->status === Status::MenungguHr && $user->isHr());
    }

    public function lihatSpl(Karyawan $user, PengajuanLembur $p): bool
    {
        return $p->status !== Status::Draf && $this->lihat($user, $p);
    }
}
