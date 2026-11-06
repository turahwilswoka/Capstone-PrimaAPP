<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\QrDinas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class QrDinasSeeder extends Seeder
{
    public function run(): void
    {
        $budi = Karyawan::query()->where('nama', 'Budi Santoso')->value('id_karyawan');
        $id = fn (string $nama) => Karyawan::query()->where('nama', $nama)->value('id_karyawan');

        foreach ([
            ['DL-2610-0007', 'Andi Pratama', 'luar_kota', 'Surabaya', 'Kunjungan pelanggan', 0, 1, 'aktif'],
            ['DL-2610-0005', 'Dewi Lestari', 'luar_negeri', 'Singapura', 'Pelatihan pemasok', 4, 8, 'aktif'],
            ['DL-2610-0003', 'Rudi Hartono', 'luar_kota', 'Semarang', 'Pemasangan panel', -24, -23, 'aktif'],
            ['DL-2609-0012', 'Maya Sari', 'luar_kota', 'Bandung', 'Survei lokasi proyek', -38, -38, 'dicabut'],
        ] as [$kode, $nama, $jenis, $tujuan, $keperluan, $mulai, $sampai, $status]) {
            QrDinas::create([
                'kode' => $kode,
                'id_karyawan' => $id($nama),
                'id_pembuat' => $budi,
                'jenis_tujuan' => $jenis,
                'tujuan' => $tujuan,
                'keperluan' => $keperluan,
                'berlaku_mulai' => today()->addDays($mulai),
                'berlaku_sampai' => today()->addDays($sampai),
                'token_hash' => hash('sha256', Str::random(40)),
                'status' => $status,
                'dicabut_pada' => $status === 'dicabut' ? today()->addDays($mulai - 1) : null,
            ]);
        }
    }
}
