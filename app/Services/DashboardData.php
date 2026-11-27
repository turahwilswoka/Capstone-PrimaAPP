<?php

namespace App\Services;

use App\Enums\StatusPengajuan as Status;
use App\Models\Karyawan;
use App\Models\PengajuanDinas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\Presensi;
use App\Models\RiwayatPersetujuan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardData
{
    public function untuk(Karyawan $pengguna, string $periode): array
    {
        $tim = Karyawan::query()->aktif()->terlihatOleh($pengguna)->pluck('id_karyawan');
        $tanggal = $periode === 'kemarin' ? $this->hariKerjaSebelum(today()) : today();
        $masuk = $this->masuk($tim, $tanggal);

        $izinHariIni = $this->izinPada($pengguna, $tanggal)->count();
        $tahapSaya = $pengguna->isHr() ? Status::MenungguHr : Status::MenungguPic;
        $lemburDasar = PengajuanLembur::query()->terlihatOleh($pengguna);

        return [
            'tanggal' => $tanggal,
            'totalKaryawan' => $tim->count(),
            'hadir' => $masuk->count(),
            'terlambat' => $masuk->where('terlambat', true)->count(),
            'menungguSaya' => $lemburDasar->clone()->where('status', $tahapSaya)->count(),
            'kehadiran' => $this->kehadiran($tim),
            'perStatus' => $this->lemburPerStatus($pengguna),
            'izinHariIni' => $izinHariIni,
            'izinMenunggu' => PengajuanIzin::query()->terlihatOleh($pengguna)->whereIn('status', [Status::MenungguPic, Status::MenungguHr])->count(),
            'belumPresensi' => max(0, $tim->count() - $masuk->count() - $izinHariIni),
            'lemburTerbaru' => $lemburDasar->clone()->telahDikirim()->with('karyawan', 'jadwal')->latest('diajukan_pada')->orderByDesc('no_pengajuan')->limit(5)->get(),
            'tertua' => $lemburDasar->clone()->where('status', $tahapSaya)->oldest('diajukan_pada')->first(),
            'tahapSaya' => $tahapSaya,
            'dinasPerhatian' => $this->dinasPerhatian($pengguna),
            'aktivitas' => $this->aktivitas($tim),
        ];
    }

    /** HR: dinas luar yang menunggu keputusannya. PIC: dinas luar yang ia ajukan dan dikembalikan untuk direvisi. */
    private function dinasPerhatian(Karyawan $pengguna): int
    {
        return PengajuanDinas::query()->terlihatOleh($pengguna)
            ->where('status', $pengguna->isHr() ? Status::MenungguHr : Status::Dikembalikan)
            ->when(! $pengguna->isHr(), fn ($q) => $q->where('id_pengaju', $pengguna->getKey()))
            ->count();
    }

    private function masuk(Collection $tim, Carbon $tanggal): Collection
    {
        return Presensi::query()->where('jenis', 'masuk')->whereIn('id_karyawan', $tim)
            ->whereDate('tanggal', $tanggal->toDateString())->get();
    }

    private function izinPada(Karyawan $pengguna, Carbon $tanggal): Collection
    {
        return PengajuanIzin::query()->terlihatOleh($pengguna)->where('status', Status::Disetujui)
            ->whereDate('tgl_mulai', '<=', $tanggal->toDateString())
            ->whereDate('tgl_selesai', '>=', $tanggal->toDateString())->get();
    }

    /** @return list<array{label: string, jumlah: int, hariIni: bool}> */
    private function kehadiran(Collection $tim): array
    {
        $hari = [];
        $tanggal = today()->isWeekend() ? $this->hariKerjaSebelum(today()) : today();

        for ($i = 0; $i < 5; $i++) {
            $hari[] = [
                'label' => $tanggal->locale('id')->translatedFormat('D j'),
                'jumlah' => $this->masuk($tim, $tanggal)->count(),
                'hariIni' => $tanggal->isToday(),
            ];
            $tanggal = $this->hariKerjaSebelum($tanggal);
        }

        return array_reverse($hari);
    }

    private function lemburPerStatus(Karyawan $pengguna): Collection
    {
        $jumlah = PengajuanLembur::query()->terlihatOleh($pengguna)->telahDikirim()
            ->whereDate('diajukan_pada', '>=', now()->startOfMonth()->toDateString())
            ->whereDate('diajukan_pada', '<=', now()->endOfMonth()->toDateString())
            ->pluck('status')->countBy(fn (Status $s) => $s->value);

        return collect([Status::MenungguHr, Status::MenungguPic, Status::Disetujui, Status::Ditolak, Status::Dikembalikan])
            ->map(fn (Status $s) => ['status' => $s, 'jumlah' => $jumlah->get($s->value, 0)]);
    }

    private function aktivitas(Collection $tim): Collection
    {
        return RiwayatPersetujuan::query()
            ->with('pelaku', 'lembur', 'izin', 'dinas')
            ->whereIn('keputusan', ['diajukan', 'dikirim_ulang', 'disetujui', 'ditolak', 'dikembalikan'])
            ->where(fn ($q) => $q->whereHas('lembur', fn ($l) => $l->whereIn('id_karyawan', $tim))
                ->orWhereHas('izin', fn ($i) => $i->whereIn('id_karyawan', $tim))
                ->orWhereHas('dinas', fn ($d) => $d->whereIn('id_karyawan', $tim)))
            ->latest('created_at')->orderByDesc('id_riwayat')->limit(4)->get();
    }

    private function hariKerjaSebelum(Carbon $tanggal): Carbon
    {
        $hasil = $tanggal->copy()->subDay();

        while ($hasil->isWeekend()) {
            $hasil->subDay();
        }

        return $hasil;
    }
}
