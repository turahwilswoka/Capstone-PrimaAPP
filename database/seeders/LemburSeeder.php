<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\LokasiKerja;
use App\Models\PengajuanLembur;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class LemburSeeder extends Seeder
{
    private Collection $karyawan;

    private Collection $lokasi;

    public function run(): void
    {
        $this->karyawan = Karyawan::with('atasan')->get()->keyBy('nama');
        $this->lokasi = LokasiKerja::query()->pluck('id_lokasi', 'nama');

        // [nomor, nama, PO, lokasi, jenis hari, status, hari sejak diajukan, mulai jadwal (hari dari sekarang), jumlah jadwal, jam mulai, jam selesai]
        foreach ([
            ['LMB-2610-0018', 'Andi Pratama', 'PO-PSI-26001', 'Area Produksi A', 'hari_kerja', 'menunggu_hr', 2, 3, 4, '17:00', '20:00'],
            ['LMB-2610-0017', 'Dewi Lestari', 'PO-PSI-26003', 'Area Finishing', 'hari_kerja', 'menunggu_pic', 3, 1, 1, '17:00', '19:00'],
            ['LMB-2610-0016', 'Rudi Hartono', 'PO-PSI-26002', 'Gudang Material', 'hari_libur', 'menunggu_hr', 4, 2, 1, '08:00', '14:00'],
            ['LMB-2610-0015', 'Siti Rahma', 'PO-PSI-26001', 'Area Produksi A', 'hari_kerja', 'disetujui', 5, 0, 1, '17:00', '20:30'],
            ['LMB-2610-0014', 'Agus Setiawan', 'PO-PSI-26004', 'Area Pengecatan', 'hari_kerja', 'ditolak', 5, -1, 1, '17:00', '20:00'],
            ['LMB-2610-0013', 'Maya Putri', 'PO-PSI-26003', 'Area Finishing', 'hari_kerja', 'disetujui', 6, -2, 1, '17:00', '19:00'],
            ['LMB-2610-0012', 'Fajar Nugroho', 'PO-PSI-26002', 'Gudang Material', 'hari_libur', 'dikembalikan', 8, 4, 1, '08:00', '12:00'],
            ['LMB-2610-0011', 'Andi Pratama', 'PO-PSI-26001', 'Area Produksi A', 'hari_libur', 'disetujui', 9, -1, 1, '08:00', '13:00'],
            ['LMB-2610-0010', 'Hendra Wijaya', 'PO-PSI-26001', 'Area Produksi A', 'hari_kerja', 'menunggu_hr', 10, 2, 2, '17:00', '19:00'],
            ['LMB-2610-0009', 'Yoga Pratama', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'menunggu_hr', 10, 3, 1, '17:00', '21:00'],
            ['LMB-2610-0008', 'Nina Anggraini', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'menunggu_hr', 11, 2, 1, '17:00', '19:30'],
            ['LMB-2610-0007', 'Eka Putri', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'menunggu_pic', 11, 1, 1, '17:00', '20:00'],
            ['LMB-2610-0006', 'Maya Sari', 'PO-PSI-26003', 'Area Finishing', 'hari_kerja', 'menunggu_pic', 12, 1, 2, '17:00', '19:00'],
            ['LMB-2610-0005', 'Lina Marlina', 'PO-PSI-26003', 'Area Finishing', 'hari_kerja', 'menunggu_pic', 12, 2, 1, '17:00', '19:00'],
            ['LMB-2610-0004', 'Siti Rahma', 'PO-PSI-26001', 'Area Produksi A', 'hari_kerja', 'disetujui', 13, -3, 1, '17:00', '20:00'],
            ['LMB-2610-0003', 'Rudi Hartono', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'disetujui', 13, -3, 1, '17:00', '19:00'],
            ['LMB-2610-0002', 'Agus Setiawan', 'PO-PSI-26004', 'Area Pengecatan', 'hari_kerja', 'disetujui', 14, -4, 2, '17:00', '20:00'],
            ['LMB-2610-0001', 'Hendra Wijaya', 'PO-PSI-26001', 'Area Produksi A', 'hari_libur', 'disetujui', 14, -4, 1, '08:00', '12:00'],
            ['LMB-2610-0019', 'Bayu Saputra', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'disetujui', 15, -5, 1, '17:00', '19:00'],
            ['LMB-2610-0020', 'Yoga Pratama', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'disetujui', 15, -5, 1, '17:00', '20:00'],
            ['LMB-2610-0022', 'Nina Anggraini', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'ditolak', 16, -6, 1, '17:00', '19:00'],
            ['LMB-2610-0023', 'Eka Putri', 'PO-PSI-26002', 'Gudang Material', 'hari_kerja', 'ditolak', 16, -6, 1, '17:00', '19:00'],
            ['LMB-2610-0024', 'Maya Sari', 'PO-PSI-26003', 'Area Finishing', 'hari_kerja', 'dikembalikan', 17, 3, 1, '17:00', '19:00'],
        ] as $b) {
            $this->buat(...$b);
        }

        $this->buatDadakan();
        $this->buatBulanLalu();
    }

    private function buat(string $nomor, string $nama, string $po, string $lokasi, string $hari, string $status, int $lalu, int $mulai, int $jumlah, string $jamMulai, string $jamSelesai, ?Carbon $diajukan = null): PengajuanLembur
    {
        $karyawan = $this->karyawan[$nama];
        // Dibatasi di awal bulan agar grafik "per bulan" dashboard selalu terisi, kapan pun seeder dijalankan.
        $diajukan ??= now()->subDays($lalu)->setTime(8, 15)->max(now()->startOfMonth()->setTime(8, 15));

        $lembur = PengajuanLembur::create([
            'no_pengajuan' => $nomor,
            'id_karyawan' => $karyawan->getKey(),
            'no_po' => $po,
            'id_lokasi' => $this->lokasi[$lokasi],
            'jenis_hari' => $hari,
            'uraian' => $nomor === 'LMB-2610-0018' ? 'Penyelesaian target produksi dan pemeriksaan hasil produksi.' : 'Penyelesaian pekerjaan '.$po.' sesuai target.',
            'status' => $status,
            'diajukan_pada' => $diajukan,
        ]);

        for ($i = 0; $i < $jumlah; $i++) {
            $lembur->jadwal()->create(['tanggal' => today()->addDays($mulai + $i), 'jam_mulai' => $jamMulai, 'jam_selesai' => $jamSelesai]);
        }

        $this->riwayat($lembur, $karyawan, $status, $diajukan, $nomor === 'LMB-2610-0018');

        return $lembur;
    }

    private function riwayat(PengajuanLembur $l, Karyawan $k, string $status, Carbon $waktu, bool $contohDesain): void
    {
        $pic = $k->atasan;
        $hr = $this->karyawan['Sari Wulandari'];
        $catat = fn (?Karyawan $pelaku, string $tahap, string $keputusan, ?string $catatan, Carbon $pada) => $l->riwayat()->create([
            'id_pelaku' => $pelaku?->getKey(), 'tahap' => $tahap, 'keputusan' => $keputusan, 'catatan' => $catatan, 'created_at' => $pada,
        ]);

        $catat($k, 'karyawan', 'diajukan', $contohDesain ? 'Target produksi akhir bulan.' : null, $waktu);
        $setelah = $waktu->copy()->addMinutes(110);

        match ($status) {
            'menunggu_hr' => $catat($pic, 'pic', 'disetujui', $contohDesain ? 'Sesuai target produksi '.$l->no_po.'.' : null, $setelah),
            'disetujui' => [$catat($pic, 'pic', 'disetujui', null, $setelah), $catat($hr, 'hr', 'disetujui', null, $setelah->copy()->addHour())],
            'ditolak' => [$catat($pic, 'pic', 'disetujui', null, $setelah), $catat($hr, 'hr', 'ditolak', 'Kapasitas lembur periode ini sudah penuh.', $setelah->copy()->addHour())],
            'dikembalikan' => $catat($pic, 'pic', 'dikembalikan', 'Mohon lengkapi uraian tugas dengan target jumlah unit.', $setelah),
            default => null,
        };
    }

    private function buatDadakan(): void
    {
        $andi = $this->karyawan['Andi Pratama'];
        $waktu = now()->subHour();

        $lembur = PengajuanLembur::create([
            'no_pengajuan' => 'LMB-2610-0021',
            'id_karyawan' => $andi->getKey(),
            'no_po' => 'PO-PSI-26001',
            'id_lokasi' => $this->lokasi['Area Produksi A'],
            'jenis_hari' => today()->isWeekend() ? 'hari_libur' : 'hari_kerja',
            'uraian' => 'Penyelesaian finishing panel PO-PSI-26001.',
            'is_dadakan' => true,
            'alasan_mendesak' => 'Pesanan pelanggan mundur, harus selesai malam ini.',
            'status' => 'menunggu_hr',
            'diajukan_pada' => $waktu,
        ]);

        $lembur->jadwal()->create(['tanggal' => today(), 'jam_mulai' => '17:00', 'jam_selesai' => '21:00']);
        $lembur->riwayat()->create(['id_pelaku' => $andi->getKey(), 'tahap' => 'karyawan', 'keputusan' => 'diajukan', 'created_at' => $waktu]);
        $lembur->riwayat()->create(['id_pelaku' => $this->karyawan['Sari Wulandari']->getKey(), 'tahap' => 'sistem', 'keputusan' => 'notifikasi_terkirim', 'created_at' => $waktu]);
        $lembur->riwayat()->create(['id_pelaku' => $andi->id_atasan, 'tahap' => 'pic', 'keputusan' => 'diketahui', 'created_at' => $waktu->copy()->addMinute()]);
    }

    private function buatBulanLalu(): void
    {
        $diajukan = now()->subMonthNoOverflow()->startOfMonth()->addDays(25)->setTime(9, 0);
        $this->buat('LMB-2609-0007', 'Andi Pratama', 'PO-PSI-26001', 'Area Produksi A', 'hari_kerja', 'ditolak', 0, -7, 1, '17:00', '20:00', $diajukan);
    }
}
