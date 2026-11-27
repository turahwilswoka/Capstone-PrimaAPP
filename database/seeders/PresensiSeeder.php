<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\LokasiKerja;
use App\Models\Presensi;
use App\Services\Geofence;
use App\Services\SecureFile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class PresensiSeeder extends Seeder
{
    /** Jumlah hadir, dari hari terlama sampai hari ini. */
    private const HADIR_PER_HARI = [15, 16, 14, 16, 13];

    /** Andi dan Dewi belum presensi agar alur presensi dapat dicoba; Lina dan Bayu sedang izin/cuti. */
    private const TIDAK_HADIR_HARI_INI = ['Andi Pratama', 'Dewi Lestari', 'Lina Marlina', 'Bayu Saputra'];

    public function run(SecureFile $berkas, Geofence $geofence): void
    {
        mt_srand(42);

        $foto = $berkas->simpanIsi($this->fotoContoh(), 'foto');
        $lokasi = LokasiKerja::query()->orderBy('id_lokasi')->first();
        $semua = Karyawan::query()->orderBy('id_karyawan')->get();

        $limaHari = $this->limaHariKerja();
        $this->bulanLalu($semua, $lokasi, $foto, $limaHari[0]);

        foreach ($limaHari as $i => $tanggal) {
            $hariIni = $tanggal->isToday();
            $hadir = $semua
                ->reject(fn (Karyawan $k) => $hariIni && in_array($k->nama, self::TIDAK_HADIR_HARI_INI, true))
                ->sortBy(fn () => mt_rand())
                ->take(self::HADIR_PER_HARI[$i])
                ->values();

            foreach ($hadir as $urut => $karyawan) {
                $terlambat = $urut < ($hariIni ? 2 : mt_rand(0, 2));
                $menit = $terlambat ? mt_rand(1, 20) : -mt_rand(0, 25);

                $this->catat($karyawan, $tanggal, 'masuk', $tanggal->copy()->setTime(8, 0)->addMinutes($menit), $lokasi, $foto, $terlambat, $geofence);

                if (! $hariIni) {
                    $this->catat($karyawan, $tanggal, 'pulang', $tanggal->copy()->setTime(17, mt_rand(0, 25)), $lokasi, $foto, false, $geofence);
                }
            }
        }
    }

    /**
     * Presensi 5 bulan sebelum lima hari kerja terakhir, agar grafik per bulan di dashboard terisi.
     * Diisi sekaligus (insert massal) karena jumlahnya ribuan baris.
     */
    private function bulanLalu(Collection $semua, LokasiKerja $lokasi, string $foto, Carbon $sampai): void
    {
        $baris = [];

        for ($hari = today()->subMonthsNoOverflow(5)->startOfMonth(); $hari->lt($sampai); $hari->addDay()) {
            if ($hari->isWeekend()) {
                continue;
            }

            foreach ($semua->sortBy(fn () => mt_rand())->take(mt_rand(12, 16))->values() as $urut => $k) {
                $terlambat = $urut < mt_rand(0, 3);
                $masuk = $hari->copy()->setTime(8, 0)->addMinutes($terlambat ? mt_rand(1, 20) : -mt_rand(0, 25));
                $baris[] = $this->barisPresensi($k, $hari, 'masuk', $masuk, $lokasi, $foto, $terlambat);
                $baris[] = $this->barisPresensi($k, $hari, 'pulang', $hari->copy()->setTime(17, mt_rand(0, 25)), $lokasi, $foto, false);
            }
        }

        foreach (array_chunk($baris, 500) as $potong) {
            Presensi::query()->insert($potong);
        }
    }

    private function barisPresensi(Karyawan $k, Carbon $tanggal, string $jenis, Carbon $waktu, LokasiKerja $lokasi, string $foto, bool $terlambat): array
    {
        return [
            'id_karyawan' => $k->getKey(), 'id_lokasi' => $lokasi->getKey(), 'tanggal' => $tanggal->toDateString(), 'waktu' => $waktu->format('Y-m-d H:i:s'),
            'jenis' => $jenis, 'metode' => 'gps', 'latitude' => $lokasi->latitude, 'longitude' => $lokasi->longitude, 'jarak_m' => 0,
            'path_foto' => $foto, 'hasil_wajah' => 'berhasil', 'terlambat' => $terlambat ? 1 : 0,
        ];
    }

    private function catat(Karyawan $k, Carbon $tanggal, string $jenis, Carbon $waktu, LokasiKerja $lokasi, string $foto, bool $terlambat, Geofence $geofence): void
    {
        $lat = $lokasi->latitude + mt_rand(-10, 10) / 100000;
        $lng = $lokasi->longitude + mt_rand(-10, 10) / 100000;

        Presensi::create([
            'id_karyawan' => $k->getKey(),
            'id_lokasi' => $lokasi->getKey(),
            'tanggal' => $tanggal->toDateString(),
            'waktu' => $waktu,
            'jenis' => $jenis,
            'metode' => 'gps',
            'latitude' => $lat,
            'longitude' => $lng,
            'jarak_m' => $geofence->jarak($lat, $lng, $lokasi->latitude, $lokasi->longitude),
            'path_foto' => $foto,
            'hasil_wajah' => 'berhasil',
            'terlambat' => $terlambat,
        ]);
    }

    /** @return list<Carbon> Lima hari kerja terakhir, terlama lebih dulu, termasuk hari ini bila hari kerja. */
    private function limaHariKerja(): array
    {
        $hari = [];
        $tanggal = today();

        while (count($hari) < 5) {
            if (! $tanggal->isWeekend()) {
                array_unshift($hari, $tanggal->copy());
            }
            $tanggal->subDay();
        }

        return $hari;
    }

    private function fotoContoh(): string
    {
        $gambar = imagecreatetruecolor(320, 426);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 28, 46, 74));
        $warna = imagecolorallocate($gambar, 58, 78, 108);
        imagefilledellipse($gambar, 160, 160, 130, 150, $warna);
        imagefilledellipse($gambar, 160, 420, 260, 260, $warna);

        ob_start();
        imagejpeg($gambar, null, 80);

        return ob_get_clean();
    }
}
