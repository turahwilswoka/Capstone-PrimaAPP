<?php

namespace App\Exceptions;

use RuntimeException;

/** Membawa judul, alasan, dan langkah perbaikan untuk layar gagal presensi. */
class PresensiDitolak extends RuntimeException
{
    public function __construct(
        public readonly string $kode,
        public readonly string $judul,
        string $alasan,
        public readonly array $langkah,
    ) {
        parent::__construct($alasan);
    }

    public static function luarArea(string $namaLokasi, float $jarak): self
    {
        return new self('luar_area', 'Di luar area kerja', sprintf('Anda berada di luar area kerja (%d m dari %s).', round($jarak), $namaLokasi), [
            'Pastikan GPS aktif dan akurasi lokasi tinggi.',
            'Pindah ke dalam area kerja, lalu pindai ulang.',
            'Bila lokasi tetap salah, hubungi Admin HR.',
        ]);
    }

    public static function tanpaLokasi(): self
    {
        return new self('tanpa_lokasi', 'Lokasi kerja belum diatur', 'Belum ada lokasi kerja aktif. Presensi belum tercatat.', [
            'Hubungi Admin HR untuk mengatur lokasi kerja.',
            'Tunggu sampai lokasi kerja diaktifkan.',
            'Ulangi presensi setelah lokasi kerja aktif.',
        ]);
    }

    public static function wajahGagal(): self
    {
        return new self('wajah_gagal', 'Verifikasi wajah gagal', 'Wajah tidak dapat diverifikasi. Presensi belum tercatat.', [
            'Cari tempat dengan cahaya yang lebih terang.',
            'Pastikan seluruh wajah berada di dalam bingkai.',
            'Bersihkan lensa kamera, lalu pindai ulang.',
        ]);
    }

    public static function sudahTercatat(string $labelJenis, string $jam): self
    {
        return new self('ganda', $labelJenis.' sudah tercatat', sprintf('%s hari ini sudah tercatat pukul %s.', $labelJenis, $jam), [
            'Periksa jam presensi pada Riwayat.',
            'Pilih jenis presensi yang belum dilakukan.',
            'Bila data salah, hubungi Admin HR.',
        ]);
    }

    public static function belumMasuk(): self
    {
        return new self('belum_masuk', 'Belum presensi masuk', 'Belum ada presensi masuk hari ini. Lakukan presensi masuk terlebih dahulu.', [
            'Buka halaman Presensi.',
            'Pilih Presensi Masuk, lalu pindai wajah.',
            'Ulangi Presensi Pulang setelah masuk tercatat.',
        ]);
    }

    public static function qrTidakBerlaku(): self
    {
        return new self('qr_tidak_berlaku', 'QR tidak dapat dipakai', 'QR dinas tidak lagi berlaku. Presensi belum tercatat.', [
            'Pindai ulang QR dari atasan.',
            'Periksa periode dinas pada QR.',
            'Hubungi atasan (PIC) untuk meminta QR baru.',
        ]);
    }
}
