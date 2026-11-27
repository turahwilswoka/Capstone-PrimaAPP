<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\PengajuanDinas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use Illuminate\Database\Seeder;

class NotifikasiSeeder extends Seeder
{
    public function run(): void
    {
        $id = fn (string $nama) => Karyawan::query()->where('nama', $nama)->value('id_karyawan');
        $lembur = fn (string $no) => PengajuanLembur::query()->where('no_pengajuan', $no)->first();
        $izin = PengajuanIzin::query()->where('no_pengajuan', 'SKT-2610-0006')->first();

        $dinasMenunggu = PengajuanDinas::query()->where('no_pengajuan', 'DNS-2610-0008')->first();
        $dinasAndi = PengajuanDinas::query()->where('no_pengajuan', 'DNS-2610-0007')->first();

        $dadakan = $lembur('LMB-2610-0021');
        $menungguHr = $lembur('LMB-2610-0018');
        $disetujui = $lembur('LMB-2610-0011');

        foreach ([
            ['Sari Wulandari', 'lembur_dadakan', $dadakan->getKey(), 'Lembur dadakan baru', 'Lembur dadakan Andi Pratama, LMB-2610-0021.', route('admin.lembur.show', $dadakan, false)],
            ['Sari Wulandari', 'pengajuan_masuk', $menungguHr->getKey(), 'Pengajuan lembur menunggu keputusan', 'Andi Pratama mengajukan LMB-2610-0018.', route('admin.lembur.show', $menungguHr, false)],
            ['Sari Wulandari', 'pengajuan_masuk', $izin->getKey(), 'Pengajuan sakit menunggu keputusan', 'Dewi Lestari mengajukan SKT-2610-0006.', route('admin.izin.show', $izin, false)],
            ['Sari Wulandari', 'pengajuan_masuk', $dinasMenunggu->getKey(), 'Pengajuan dinas luar menunggu keputusan', 'Budi Santoso mengajukan dinas luar Malang untuk Siti Rahma (DNS-2610-0008).', route('admin.dinas.show', $dinasMenunggu, false)],
            ['Andi Pratama', 'qr_dinas', $dinasAndi->getKey(), 'QR dinas luar tersedia', 'Tujuan Surabaya (luar kota). Unduh QR di halaman QR Dinas Saya, lalu unggah saat presensi.', route('m.qr-dinas', [], false)],
            ['Budi Santoso', 'lembur_dadakan_info', $dadakan->getKey(), 'Lembur dadakan tim Anda', 'Lembur dadakan Andi Pratama, LMB-2610-0021. Tidak menahan proses.', route('admin.lembur.show', $dadakan, false)],
            ['Andi Pratama', 'status_pengajuan', $menungguHr->getKey(), 'Status pengajuan berubah', 'LMB-2610-0018 disetujui PIC.', route('m.lembur.show', $menungguHr, false)],
            ['Andi Pratama', 'status_pengajuan', $disetujui->getKey(), 'Status pengajuan berubah', 'LMB-2610-0011 disetujui HR.', route('m.lembur.show', $disetujui, false)],
        ] as [$nama, $jenis, $ref, $judul, $isi, $tautan]) {
            Notifikasi::create(['id_penerima' => $id($nama), 'jenis' => $jenis, 'id_referensi' => $ref, 'judul' => $judul, 'isi' => $isi, 'tautan' => $tautan]);
        }
    }
}
