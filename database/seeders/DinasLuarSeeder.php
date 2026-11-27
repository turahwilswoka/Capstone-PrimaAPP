<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\PengajuanDinas;
use App\Models\QrDinas;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/** Dinas luar dengan semua status, dan QR yang diterbitkan dari dinas yang disetujui (token tersimpan terenkripsi). */
class DinasLuarSeeder extends Seeder
{
    private Collection $karyawan;

    public function run(): void
    {
        $this->karyawan = Karyawan::query()->get()->keyBy('nama');

        // [no dinas, karyawan, pengaju, jenis, tujuan, keperluan, mulai, selesai (hari dari sekarang), status, hari sejak diajukan, kode QR]
        foreach ([
            ['DNS-2610-0007', 'Andi Pratama', 'Budi Santoso', 'luar_kota', 'Surabaya', 'Kunjungan pelanggan', 0, 1, 'disetujui', 3, 'DL-2610-0007'],
            ['DNS-2610-0005', 'Dewi Lestari', 'Budi Santoso', 'luar_negeri', 'Singapura', 'Pelatihan pemasok', 4, 8, 'disetujui', 5, 'DL-2610-0005'],
            ['DNS-2610-0003', 'Rudi Hartono', 'Budi Santoso', 'luar_kota', 'Semarang', 'Pemasangan panel', -24, -23, 'disetujui', 28, 'DL-2610-0003'],
            ['DNS-2609-0012', 'Maya Sari', 'Budi Santoso', 'luar_kota', 'Bandung', 'Survei lokasi proyek', -38, -38, 'disetujui', 42, 'DL-2609-0012'],
            ['DNS-2610-0008', 'Siti Rahma', 'Budi Santoso', 'luar_kota', 'Malang', 'Audit pemasok', 10, 12, 'menunggu_hr', 1, null],
            ['DNS-2610-0009', 'Fajar Nugroho', 'Ratna Kusuma', 'luar_kota', 'Jakarta', 'Rapat vendor', 6, 6, 'menunggu_hr', 2, null],
            ['DNS-2610-0010', 'Hendra Wijaya', 'Budi Santoso', 'luar_kota', 'Medan', 'Pelatihan operator', 15, 18, 'dikembalikan', 4, null],
            ['DNS-2610-0011', 'Yoga Pratama', 'Ratna Kusuma', 'luar_kota', 'Denpasar', 'Penjajakan pelanggan', 3, 4, 'ditolak', 6, null],
        ] as [$nomor, $nama, $pengaju, $jenis, $tujuan, $keperluan, $mulai, $selesai, $status, $lalu, $kodeQr]) {
            $dinas = $this->buatDinas($nomor, $nama, $pengaju, $jenis, $tujuan, $keperluan, $mulai, $selesai, $status, $lalu);

            if ($kodeQr) {
                $this->buatQr($dinas, $kodeQr, $this->karyawan[$pengaju], $kodeQr === 'DL-2609-0012' ? 'dicabut' : 'aktif');
            }
        }

        // Dinas PIC: atasannya HR, jadi HR yang mengajukan dan langsung menyetujui, lalu menerbitkan QR.
        $hr = $this->karyawan['Sari Wulandari'];
        $dinasPic = $this->buatDinas('DNS-2610-0012', 'Ratna Kusuma', 'Sari Wulandari', 'luar_kota', 'Jakarta', 'Koordinasi distribusi', 2, 3, 'disetujui', 1);
        $this->buatQr($dinasPic, 'DL-2610-0006', $hr, 'aktif');
    }

    private function buatDinas(string $nomor, string $nama, string $pengaju, string $jenis, string $tujuan, string $keperluan, int $mulai, int $selesai, string $status, int $lalu): PengajuanDinas
    {
        $diajukan = now()->subDays($lalu)->setTime(9, 0)->min(now());
        $orangPengaju = $this->karyawan[$pengaju];

        $dinas = PengajuanDinas::create([
            'no_pengajuan' => $nomor,
            'id_karyawan' => $this->karyawan[$nama]->getKey(),
            'id_pengaju' => $orangPengaju->getKey(),
            'jenis_tujuan' => $jenis,
            'tujuan' => $tujuan,
            'keperluan' => $keperluan,
            'tgl_mulai' => today()->addDays($mulai),
            'tgl_selesai' => today()->addDays($selesai),
            'status' => $status,
            'diajukan_pada' => $diajukan,
        ]);

        $this->riwayat($dinas, $orangPengaju, $status, $diajukan);

        return $dinas;
    }

    private function riwayat(PengajuanDinas $dinas, Karyawan $pengaju, string $status, Carbon $diajukan): void
    {
        $hr = $this->karyawan['Sari Wulandari'];
        $tahapPengaju = $pengaju->isHr() ? 'hr' : 'pic';
        $catat = fn (Karyawan $pelaku, string $tahap, string $keputusan, ?string $catatan, Carbon $pada) => $dinas->riwayat()->create([
            'id_pelaku' => $pelaku->getKey(), 'tahap' => $tahap, 'keputusan' => $keputusan, 'catatan' => $catatan, 'created_at' => $pada->min(now()),
        ]);

        $catat($pengaju, $tahapPengaju, 'diajukan', $pengaju->isHr() ? null : 'Mohon persetujuan dinas luar.', $diajukan);
        $putusan = $diajukan->copy()->addHours(3);

        match ($status) {
            'disetujui' => $catat($hr, 'hr', 'disetujui', $pengaju->isHr() ? 'Diajukan langsung oleh HR untuk PIC.' : null, $putusan),
            'ditolak' => $catat($hr, 'hr', 'ditolak', 'Jadwal produksi pada periode itu sedang padat.', $putusan),
            'dikembalikan' => $catat($hr, 'hr', 'dikembalikan', 'Mohon rinci keperluan dan nama peserta pelatihan.', $putusan),
            default => null,
        };
    }

    private function buatQr(PengajuanDinas $dinas, string $kode, Karyawan $penerbit, string $status): void
    {
        $token = Str::random(40);

        QrDinas::create([
            'kode' => $kode,
            'id_dinas' => $dinas->getKey(),
            'id_karyawan' => $dinas->id_karyawan,
            'id_pembuat' => $penerbit->getKey(),
            'jenis_tujuan' => $dinas->jenis_tujuan,
            'tujuan' => $dinas->tujuan,
            'keperluan' => $dinas->keperluan,
            'berlaku_mulai' => $dinas->tgl_mulai,
            'berlaku_sampai' => $dinas->tgl_selesai,
            'token_hash' => hash('sha256', $token),
            'token_terenkripsi' => Crypt::encryptString($token),
            'status' => $status,
            'dicabut_pada' => $status === 'dicabut' ? $dinas->tgl_mulai->copy()->subDay() : null,
        ]);
    }
}
