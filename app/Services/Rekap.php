<?php

namespace App\Services;

use App\Enums\JenisIzin;
use App\Enums\JenisPresensi;
use App\Enums\StatusPengajuan;
use App\Models\JadwalLembur;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Rekap
{
    /** @return Collection<int, array<string, mixed>> Satu baris per karyawan aktif pada bulan YYYY-MM, dibatasi lingkup pengguna bila diberikan. */
    public function bulan(string $bulan, ?Karyawan $pengguna = null): Collection
    {
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        $masuk = Presensi::query()->where('jenis', JenisPresensi::Masuk)
            ->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString())
            ->get()->groupBy('id_karyawan');

        $lembur = PengajuanLembur::query()->where('status', StatusPengajuan::Disetujui)
            ->with(['jadwal' => fn ($q) => $q->whereDate('tanggal', '>=', $awal->toDateString())->whereDate('tanggal', '<=', $akhir->toDateString())])
            ->get()->groupBy('id_karyawan');

        $izin = PengajuanIzin::query()->where('status', StatusPengajuan::Disetujui)
            ->whereDate('tgl_mulai', '<=', $akhir->toDateString())
            ->whereDate('tgl_selesai', '>=', $awal->toDateString())
            ->get()->groupBy('id_karyawan');

        return Karyawan::query()->aktif()->when($pengguna, fn ($q) => $q->terlihatOleh($pengguna))->orderBy('nama')->get()->map(function (Karyawan $k) use ($masuk, $lembur, $izin, $awal, $akhir) {
            $presensi = $masuk->get($k->getKey(), collect());
            $izinnya = $izin->get($k->getKey(), collect());
            $jam = $lembur->get($k->getKey(), collect())
                ->flatMap(fn (PengajuanLembur $l) => $l->jadwal)
                ->sum(fn (JadwalLembur $j) => $j->durasiJam());

            return [
                'nik' => $k->nik,
                'nama' => $k->nama,
                'departemen' => $k->departemen,
                'hari_hadir' => $presensi->count(),
                'hari_terlambat' => $presensi->where('terlambat', true)->count(),
                'jam_lembur' => round($jam, 2),
                'hari_izin' => $this->jumlahHari($izinnya, JenisIzin::Izin, $awal, $akhir),
                'hari_sakit' => $this->jumlahHari($izinnya, JenisIzin::Sakit, $awal, $akhir),
                'hari_cuti' => $this->jumlahHari($izinnya, JenisIzin::Cuti, $awal, $akhir),
            ];
        })->values();
    }

    /** Pengajuan yang melewati batas bulan hanya dihitung bagian yang jatuh di bulan ini. */
    private function jumlahHari(Collection $izin, JenisIzin $jenis, Carbon $awal, Carbon $akhir): int
    {
        return $izin->where('jenis', $jenis)->sum(function (PengajuanIzin $i) use ($awal, $akhir) {
            $mulai = $i->tgl_mulai->max($awal);
            $selesai = $i->tgl_selesai->min($akhir);

            return (int) $mulai->copy()->startOfDay()->diffInDays($selesai->copy()->startOfDay()) + 1;
        });
    }
}
