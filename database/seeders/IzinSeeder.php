<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Services\SecureFile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class IzinSeeder extends Seeder
{
    private Collection $karyawan;

    private string $pdf;

    private string $gambar;

    public function run(SecureFile $berkas): void
    {
        $this->karyawan = Karyawan::with('atasan')->get()->keyBy('nama');
        $this->pdf = $berkas->simpanIsi(Pdf::loadHTML('<h2>Surat keterangan (contoh)</h2><p>Berkas contoh untuk purwarupa Prima Presence. Bukan dokumen asli.</p>')->output(), 'bukti');
        $this->gambar = $berkas->simpanIsi($this->gambarContoh(), 'bukti');

        foreach ([
            ['SKT-2610-0006', 'Dewi Lestari', 'sakit', 0, 1, 'Demam tinggi dan disarankan istirahat oleh dokter.', 'menunggu_hr', [['Surat_dokter.pdf', 412], ['Resep_obat.jpg', 1229], ['Hasil_lab.pdf', 640]]],
            ['IZN-2609-0011', 'Andi Pratama', 'izin', -35, -35, 'Mengurus dokumen kependudukan.', 'ditolak', [['Surat_keterangan.pdf', 180]]],
            ['CUT-2610-0002', 'Andi Pratama', 'cuti', 7, 8, 'Acara keluarga di luar kota.', 'menunggu_pic', [['Surat_pendukung.pdf', 210]]],
            ['SKT-2610-0004', 'Andi Pratama', 'sakit', -9, -8, 'Demam dan batuk, disarankan istirahat.', 'disetujui', [['Surat_dokter.pdf', 380], ['Resep_obat.jpg', 950]]],
            ['IZN-2610-0012', 'Lina Marlina', 'izin', 0, 0, 'Mengantar orang tua berobat.', 'disetujui', [['Surat_keterangan.pdf', 160]]],
            ['CUT-2610-0003', 'Bayu Saputra', 'cuti', 0, 1, 'Pernikahan saudara kandung.', 'disetujui', [['Undangan.jpg', 720]]],
        ] as $b) {
            $this->buat(...$b);
        }
    }

    private function buat(string $nomor, string $nama, string $jenis, int $mulai, int $selesai, string $alasan, string $status, array $bukti): void
    {
        $k = $this->karyawan[$nama];
        $diajukan = now()->addDays(min($mulai, 0))->setTime(7, 48)->min(now());

        $izin = PengajuanIzin::create([
            'no_pengajuan' => $nomor, 'id_karyawan' => $k->getKey(), 'jenis' => $jenis,
            'tgl_mulai' => today()->addDays($mulai), 'tgl_selesai' => today()->addDays($selesai),
            'alasan' => $alasan, 'status' => $status, 'diajukan_pada' => $diajukan,
        ]);

        foreach ($bukti as [$namaBerkas, $ukuran]) {
            $pdf = str_ends_with($namaBerkas, '.pdf');
            $izin->bukti()->create([
                'nama_berkas' => $namaBerkas,
                'tipe_berkas' => $pdf ? 'application/pdf' : 'image/jpeg',
                'ukuran_kb' => $ukuran,
                'path_berkas' => $pdf ? $this->pdf : $this->gambar,
            ]);
        }

        $catat = fn (?Karyawan $pelaku, string $tahap, string $keputusan, ?string $catatan, $pada) => $izin->riwayat()->create([
            'id_pelaku' => $pelaku?->getKey(), 'tahap' => $tahap, 'keputusan' => $keputusan, 'catatan' => $catatan, 'created_at' => $pada->min(now()),
        ]);
        $hr = $this->karyawan['Sari Wulandari'];

        $catat($k, 'karyawan', 'diajukan', null, $diajukan);
        match ($status) {
            'menunggu_hr' => $catat($k->atasan, 'pic', 'disetujui', 'Bukti sesuai.', $diajukan->copy()->addMinutes(82)),
            'disetujui' => [$catat($k->atasan, 'pic', 'disetujui', null, $diajukan->copy()->addHour()), $catat($hr, 'hr', 'disetujui', null, $diajukan->copy()->addHours(2))],
            'ditolak' => $catat($k->atasan, 'pic', 'ditolak', 'Bukti tidak sesuai dengan alasan.', $diajukan->copy()->addHour()),
            default => null,
        };
    }

    private function gambarContoh(): string
    {
        $gambar = imagecreatetruecolor(600, 400);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 244, 247, 251));
        imagestring($gambar, 5, 170, 190, 'Berkas contoh (bukan asli)', imagecolorallocate($gambar, 9, 38, 75));

        ob_start();
        imagejpeg($gambar, null, 80);

        return ob_get_clean();
    }
}
