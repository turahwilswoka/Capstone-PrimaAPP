<?php

namespace App\Services;

use App\Enums\JenisPresensi;
use App\Enums\MetodePresensi;
use App\Exceptions\PresensiDitolak;
use App\Models\Karyawan;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\QrDinas;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;

class PresensiService
{
    public function __construct(
        private Geofence $geofence,
        private FaceVerifier $wajah,
        private SecureFile $berkas,
        private QrDinasService $qr,
    ) {}

    public function catatGps(Karyawan $karyawan, JenisPresensi $jenis, float $lat, float $lng, UploadedFile $foto): Presensi
    {
        $hasil = $this->geofence->terdekat($lat, $lng) ?? throw PresensiDitolak::tanpaLokasi();

        if (! $hasil['sah']) {
            throw PresensiDitolak::luarArea($hasil['lokasi']->nama, $hasil['jarak']);
        }

        return $this->simpan($karyawan, $jenis, $foto, [
            'id_lokasi' => $hasil['lokasi']->getKey(),
            'metode' => MetodePresensi::Gps,
            'latitude' => $lat,
            'longitude' => $lng,
            'jarak_m' => $hasil['jarak'],
        ]);
    }

    public function catatDinas(Karyawan $karyawan, JenisPresensi $jenis, QrDinas $qr, UploadedFile $foto): Presensi
    {
        if (! $this->qr->berlakuUntuk($qr, $karyawan)) {
            throw PresensiDitolak::qrTidakBerlaku();
        }

        return $this->simpan($karyawan, $jenis, $foto, ['id_qr' => $qr->getKey(), 'metode' => MetodePresensi::QrDinas]);
    }

    public function terlambat(CarbonInterface $waktu, JenisPresensi $jenis): bool
    {
        if ($jenis !== JenisPresensi::Masuk) {
            return false;
        }

        // Dibandingkan per menit, sama dengan ketelitian jam yang dilihat karyawan.
        $batas = $waktu->copy()->setTimeFromTimeString(config('presensi.jam_masuk'))
            ->addMinutes((int) Pengaturan::nilai('toleransi_menit'));

        return $waktu->copy()->startOfMinute()->gt($batas);
    }

    private function simpan(Karyawan $karyawan, JenisPresensi $jenis, UploadedFile $foto, array $data): Presensi
    {
        $waktu = now();
        $this->pastikanUrutan($karyawan, $jenis, $waktu);

        if (! $this->wajah->verifikasi($foto->get())) {
            throw PresensiDitolak::wajahGagal();
        }

        $path = $this->berkas->simpanUpload($foto, 'foto');

        try {
            return Presensi::create([...$data,
                'id_karyawan' => $karyawan->getKey(),
                'tanggal' => $waktu->toDateString(),
                'waktu' => $waktu,
                'jenis' => $jenis,
                'path_foto' => $path,
                'hasil_wajah' => 'berhasil',
                'terlambat' => $this->terlambat($waktu, $jenis),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dua kiriman bersamaan: indeks unik yang menjadi penentu akhir.
            $this->berkas->hapus($path);
            throw PresensiDitolak::sudahTercatat($jenis->label(), $waktu->format('H:i'));
        }
    }

    private function pastikanUrutan(Karyawan $karyawan, JenisPresensi $jenis, CarbonInterface $waktu): void
    {
        $hariIni = Presensi::query()->where('id_karyawan', $karyawan->getKey())
            ->whereDate('tanggal', $waktu->toDateString())->get()->keyBy(fn (Presensi $p) => $p->jenis->value);

        if ($ada = $hariIni->get($jenis->value)) {
            throw PresensiDitolak::sudahTercatat($jenis->label(), $ada->waktu->format('H:i'));
        }

        if ($jenis === JenisPresensi::Pulang && ! $hariIni->has(JenisPresensi::Masuk->value)) {
            throw PresensiDitolak::belumMasuk();
        }
    }
}
