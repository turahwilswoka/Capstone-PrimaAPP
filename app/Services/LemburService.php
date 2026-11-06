<?php

namespace App\Services;

use App\Enums\JenisHari;
use App\Enums\StatusPengajuan;
use App\Models\Karyawan;
use App\Models\PengajuanLembur;
use Illuminate\Support\Facades\DB;

class LemburService
{
    public function __construct(private NomorPengajuan $nomor, private AlurPersetujuan $alur) {}

    public function simpan(Karyawan $pemilik, array $data, ?PengajuanLembur $lembur, bool $kirim): PengajuanLembur
    {
        $lembur = $this->tulis($pemilik, $data, $lembur, ['is_dadakan' => false, 'alasan_mendesak' => null]);

        if ($kirim) {
            $this->alur->kirim($lembur, $pemilik);
        }

        return $lembur;
    }

    public function dadakan(Karyawan $pemilik, array $data, ?PengajuanLembur $lembur = null): PengajuanLembur
    {
        $lembur = $this->tulis($pemilik, $data, $lembur, [
            'is_dadakan' => true,
            'jenis_hari' => today()->isWeekend() ? JenisHari::HariLibur : JenisHari::HariKerja,
        ]);
        $this->alur->kirim($lembur, $pemilik);

        return $lembur;
    }

    private function tulis(Karyawan $pemilik, array $data, ?PengajuanLembur $lembur, array $tambahan): PengajuanLembur
    {
        $jadwal = $data['jadwal'] ?? [];
        $kolom = [...collect($data)->except('jadwal', 'aksi')->all(), ...$tambahan];

        return DB::transaction(function () use ($pemilik, $lembur, $kolom, $jadwal) {
            $lembur ??= new PengajuanLembur([
                'no_pengajuan' => $this->nomor->berikutnya('LMB'),
                'id_karyawan' => $pemilik->getKey(),
                'status' => StatusPengajuan::Draf,
            ]);
            $lembur->fill($kolom)->save();

            $lembur->jadwal()->delete();
            $lembur->jadwal()->createMany($jadwal);

            return $lembur;
        }, 3);
    }
}
