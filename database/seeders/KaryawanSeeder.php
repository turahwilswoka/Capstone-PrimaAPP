<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KaryawanSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make('Password123!');

        $buat = fn (string $nik, string $nama, string $email, string $peran, string $jenis, string $jabatan, string $departemen, ?int $atasan = null) => Karyawan::create([
            'nik' => $nik, 'nama' => $nama, 'email' => $email.'@primasurface.test', 'password' => $sandi, 'peran' => $peran,
            'jenis' => $jenis, 'jabatan' => $jabatan, 'departemen' => $departemen, 'id_atasan' => $atasan, 'aktif' => true,
        ]);

        $buat('EMP-2026-090', 'Sari Wulandari', 'hr', 'hr', 'tetap', 'Admin HR', 'Human Resources');
        $budi = $buat('EMP-2026-002', 'Budi Santoso', 'budi', 'pic', 'tetap', 'Supervisor Produksi', 'Produksi')->getKey();
        $ratna = $buat('EMP-2026-003', 'Ratna Kusuma', 'ratna', 'pic', 'tetap', 'Supervisor Gudang', 'Gudang')->getKey();

        foreach ([
            ['EMP-2026-001', 'Andi Pratama', 'andi', 'tetap', 'Operator Produksi', 'Produksi', $budi],
            ['EMP-2026-014', 'Dewi Lestari', 'dewi', 'tetap', 'Staf Quality Control', 'Quality Control', $budi],
            ['EMP-2026-022', 'Rudi Hartono', 'rudi', 'kontrak', 'Operator Produksi', 'Produksi', $budi],
            ['EMP-2026-009', 'Siti Rahma', 'siti', 'tetap', 'Operator Produksi', 'Produksi', $budi],
            ['EMP-2026-031', 'Agus Setiawan', 'agus', 'harian', 'Operator Pengecatan', 'Produksi', $budi],
            ['EMP-2026-012', 'Maya Sari', 'mayasari', 'kontrak', 'Operator Produksi', 'Produksi', $budi],
            ['EMP-2026-018', 'Maya Putri', 'mayaputri', 'kontrak', 'Operator Finishing', 'Produksi', $budi],
            ['EMP-2026-005', 'Hendra Wijaya', 'hendra', 'harian', 'Operator Produksi', 'Produksi', $budi],
            ['EMP-2026-007', 'Lina Marlina', 'lina', 'tetap', 'Staf Quality Control', 'Quality Control', $budi],
            ['EMP-2026-027', 'Fajar Nugroho', 'fajar', 'tetap', 'Staf Gudang', 'Gudang', $ratna],
            ['EMP-2026-011', 'Yoga Pratama', 'yoga', 'kontrak', 'Staf Gudang', 'Gudang', $ratna],
            ['EMP-2026-016', 'Nina Anggraini', 'nina', 'tetap', 'Admin Gudang', 'Gudang', $ratna],
            ['EMP-2026-020', 'Bayu Saputra', 'bayu', 'harian', 'Staf Gudang', 'Gudang', $ratna],
            ['EMP-2026-024', 'Eka Putri', 'eka', 'kontrak', 'Staf Gudang', 'Gudang', $ratna],
        ] as [$nik, $nama, $email, $jenis, $jabatan, $departemen, $atasan]) {
            $buat($nik, $nama, $email, 'karyawan', $jenis, $jabatan, $departemen, $atasan);
        }
    }
}
