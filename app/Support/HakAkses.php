<?php

namespace App\Support;

/**
 * Batasan hak akses dan fitur per peran. Satu sumber untuk halaman Hak Akses dan tes yang
 * mencocokkan isinya dengan rute sungguhan, sehingga dokumen ini tidak bisa menyimpang dari aplikasi.
 *
 * Nilai "Tidak" berarti ditolak (403); nilai lain berarti diizinkan dengan batasan yang tertulis.
 * Kunci `rute` (opsional) adalah halaman GET tanpa parameter yang diuji untuk ketiga peran.
 */
class HakAkses
{
    public const TIDAK = 'Tidak';

    /** @return array<string, list<array{fitur: string, karyawan: string, pic: string, hr: string, rute?: string}>> */
    public static function matriks(): array
    {
        return [
            'Presensi' => [
                ['fitur' => 'Presensi Face Scan sendiri', 'karyawan' => 'Ya', 'pic' => 'Ya', 'hr' => 'Ya', 'rute' => 'm.presensi.index'],
                ['fitur' => 'Unduh QR Dinas Saya, lalu unggah atau pindai untuk presensi dinas luar', 'karyawan' => 'Ya', 'pic' => 'Ya', 'hr' => 'Ya', 'rute' => 'm.qr-dinas'],
                ['fitur' => 'Melihat presensi orang lain', 'karyawan' => self::TIDAK, 'pic' => 'Tim sendiri', 'hr' => 'Semua', 'rute' => 'admin.presensi'],
                ['fitur' => 'Dashboard dan visualisasi presensi per bulan', 'karyawan' => self::TIDAK, 'pic' => 'Tim sendiri', 'hr' => 'Semua', 'rute' => 'admin.dashboard'],
                ['fitur' => 'Rekap dan ekspor Excel', 'karyawan' => self::TIDAK, 'pic' => 'Tim sendiri', 'hr' => 'Semua', 'rute' => 'admin.rekap'],
            ],
            'Pengajuan lembur, izin, sakit, dan cuti' => [
                ['fitur' => 'Mengajukan lembur (terjadwal dan dadakan)', 'karyawan' => 'Ya', 'pic' => self::TIDAK, 'hr' => self::TIDAK, 'rute' => 'm.lembur.index'],
                ['fitur' => 'Mengajukan izin, sakit, dan cuti', 'karyawan' => 'Ya', 'pic' => self::TIDAK, 'hr' => self::TIDAK, 'rute' => 'm.izin.index'],
                ['fitur' => 'Melihat pengajuan lembur dan izin', 'karyawan' => 'Milik sendiri', 'pic' => 'Tim sendiri', 'hr' => 'Semua'],
                ['fitur' => 'Memutus pengajuan tahap PIC', 'karyawan' => self::TIDAK, 'pic' => 'Tim sendiri', 'hr' => self::TIDAK],
                ['fitur' => 'Memutus pengajuan tahap HR', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => 'Ya'],
            ],
            'Dinas luar kota dan luar negeri' => [
                ['fitur' => 'Mengajukan dinas luar', 'karyawan' => self::TIDAK, 'pic' => 'Untuk anggota tim', 'hr' => 'Untuk PIC (langsung disetujui)', 'rute' => 'admin.dinas.create'],
                ['fitur' => 'Melihat pengajuan dinas luar', 'karyawan' => self::TIDAK, 'pic' => 'Tim sendiri', 'hr' => 'Semua', 'rute' => 'admin.dinas.index'],
                ['fitur' => 'Menyetujui, menolak, atau mengembalikan dinas luar', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => 'Ya'],
                ['fitur' => 'Menerbitkan QR dinas (hanya dari dinas yang sudah disetujui HR)', 'karyawan' => self::TIDAK, 'pic' => 'Anggota tim', 'hr' => 'Untuk PIC', 'rute' => 'admin.qr.index'],
                ['fitur' => 'Mencabut QR dinas', 'karyawan' => self::TIDAK, 'pic' => 'QR yang diterbitkannya', 'hr' => 'Semua'],
                ['fitur' => 'Tim Saya', 'karyawan' => self::TIDAK, 'pic' => 'Ya', 'hr' => self::TIDAK, 'rute' => 'admin.tim'],
            ],
            'Akun dan pengaturan' => [
                ['fitur' => 'Mengelola akun (buat, ubah, nonaktifkan)', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => 'Ya', 'rute' => 'admin.karyawan.index'],
                ['fitur' => 'Membuat akun PIC dan memindahkan anggota tim ke PIC itu', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => 'Ya', 'rute' => 'admin.karyawan.create'],
                ['fitur' => 'Membuat akun HR lain (akun HR bersifat tunggal)', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => self::TIDAK],
                ['fitur' => 'Pengaturan lokasi kerja, toleransi, alur persetujuan, dan simulasi wajah', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => 'Ya', 'rute' => 'admin.pengaturan'],
                ['fitur' => 'API payroll (dengan kunci API)', 'karyawan' => self::TIDAK, 'pic' => self::TIDAK, 'hr' => 'Ya'],
                ['fitur' => 'Notifikasi lembur dadakan', 'karyawan' => self::TIDAK, 'pic' => 'Informasi saja', 'hr' => 'Ya'],
                ['fitur' => 'Halaman Hak Akses', 'karyawan' => self::TIDAK, 'pic' => 'Ya', 'hr' => 'Ya', 'rute' => 'admin.hak-akses'],
            ],
        ];
    }

    public static function diizinkan(string $nilai): bool
    {
        return $nilai !== self::TIDAK;
    }
}
