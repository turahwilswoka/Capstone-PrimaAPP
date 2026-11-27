<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data visualisasi presensi per bulan untuk dashboard, dibatasi lingkup pengguna (PIC: tim sendiri, HR: semua).
 * Hanya presensi masuk yang dihitung, dan hanya hari kerja Senin sampai Jumat (belum ada kalender libur).
 */
class PresensiBulanan
{
    private const BULAN_TREN = 6;

    /** @return array<string, mixed> */
    public function untuk(Karyawan $pengguna, string $bulan): array
    {
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $tim = Karyawan::query()->aktif()->terlihatOleh($pengguna)->pluck('id_karyawan');
        $perTanggal = $this->perTanggal($tim, $awal->copy()->subMonths(self::BULAN_TREN - 1), $awal->copy()->endOfMonth());

        $harian = $this->harian($awal, $perTanggal, $tim->count());

        return [
            'bulan' => $awal,
            'jumlahTim' => $tim->count(),
            'harian' => $harian,
            'ringkas' => $this->ringkas($harian, $tim->count()),
            'tren' => $this->tren($awal, $perTanggal, $tim->count()),
            'sebelumnya' => $awal->copy()->subMonth()->format('Y-m'),
            'berikutnya' => $awal->isSameMonth(today()) ? null : $awal->copy()->addMonth()->format('Y-m'),
        ];
    }

    /** @return Collection<string, Presensi> Kunci Y-m-d, nilai berisi hadir, terlambat, dan dinas pada tanggal itu. */
    private function perTanggal(Collection $tim, Carbon $dari, Carbon $sampai): Collection
    {
        return Presensi::query()->where('jenis', 'masuk')->whereIn('id_karyawan', $tim)
            ->whereDate('tanggal', '>=', $dari->toDateString())->whereDate('tanggal', '<=', $sampai->toDateString())
            ->selectRaw("tanggal, COUNT(*) AS hadir, SUM(CASE WHEN terlambat = 1 THEN 1 ELSE 0 END) AS terlambat, SUM(CASE WHEN metode = 'qr_dinas' THEN 1 ELSE 0 END) AS dinas")
            ->groupBy('tanggal')->get()
            ->keyBy(fn (Presensi $p) => $p->tanggal->toDateString());
    }

    /**
     * Hari kerja yang sudah berjalan di bulan itu, ditambah hari lain bila ada presensi (mis. lembur akhir pekan).
     *
     * @return list<array{tanggal: Carbon, hadir: int, terlambat: int, tepat: int, dinas: int, kerja: bool, persenTepat: float, persenTerlambat: float}>
     */
    private function harian(Carbon $awal, Collection $perTanggal, int $jumlahTim): array
    {
        $hasil = [];
        $batas = $awal->copy()->endOfMonth()->min(today());

        for ($hari = $awal->copy(); $hari->lte($batas); $hari->addDay()) {
            $baris = $perTanggal->get($hari->toDateString());
            if ($hari->isWeekend() && ! $baris) {
                continue;
            }

            $hadir = (int) ($baris->hadir ?? 0);
            $terlambat = (int) ($baris->terlambat ?? 0);
            $skala = max(1, $jumlahTim);

            $hasil[] = [
                'tanggal' => $hari->copy(),
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'tepat' => $hadir - $terlambat,
                'dinas' => (int) ($baris->dinas ?? 0),
                'kerja' => ! $hari->isWeekend(),
                'persenTepat' => min(100, ($hadir - $terlambat) / $skala * 100),
                'persenTerlambat' => min(100, $terlambat / $skala * 100),
            ];
        }

        return $hasil;
    }

    /** @param list<array<string, mixed>> $harian */
    private function ringkas(array $harian, int $jumlahTim): array
    {
        $hari = collect($harian);
        $hariKerja = $hari->where('kerja', true)->count();
        $hadir = $hari->sum('hadir');

        return [
            'hariKerja' => $hariKerja,
            'hadir' => $hadir,
            'terlambat' => $hari->sum('terlambat'),
            'dinas' => $hari->sum('dinas'),
            'rataRata' => $hariKerja ? round($hadir / $hariKerja, 1) : 0.0,
            'tingkat' => $this->tingkat($hadir, $hariKerja, $jumlahTim),
        ];
    }

    /** @return list<array{bulan: Carbon, hadir: int, terlambat: int, tingkat: float, dipilih: bool}> Terlama lebih dulu. */
    private function tren(Carbon $dipilih, Collection $perTanggal, int $jumlahTim): array
    {
        $hasil = [];

        for ($i = self::BULAN_TREN - 1; $i >= 0; $i--) {
            $bulan = $dipilih->copy()->subMonths($i);
            $harian = collect($this->harian($bulan, $perTanggal, $jumlahTim));
            $hariKerja = $harian->where('kerja', true)->count();
            $hadir = $harian->sum('hadir');

            $hasil[] = [
                'bulan' => $bulan,
                'hadir' => $hadir,
                'terlambat' => $harian->sum('terlambat'),
                'tingkat' => $this->tingkat($hadir, $hariKerja, $jumlahTim),
                'dipilih' => $i === 0,
            ];
        }

        return $hasil;
    }

    /** Dihitung terhadap jumlah karyawan aktif saat ini; bulan lampau dengan tim yang berbeda hanya perkiraan. */
    private function tingkat(int $hadir, int $hariKerja, int $jumlahTim): float
    {
        $kapasitas = $hariKerja * $jumlahTim;

        return $kapasitas ? min(100, round($hadir / $kapasitas * 100, 1)) : 0.0;
    }
}
