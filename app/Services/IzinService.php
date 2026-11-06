<?php

namespace App\Services;

use App\Enums\JenisIzin;
use App\Enums\StatusPengajuan;
use App\Models\BuktiIzin;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class IzinService
{
    public function __construct(private NomorPengajuan $nomor, private AlurPersetujuan $alur, private SecureFile $berkas) {}

    /** @param list<UploadedFile> $unggahan  @param list<int> $hapusBukti */
    public function simpan(Karyawan $pemilik, array $data, array $unggahan, array $hapusBukti, ?PengajuanIzin $izin, bool $kirim): PengajuanIzin
    {
        $izin = DB::transaction(function () use ($pemilik, $data, $izin) {
            $jenis = JenisIzin::from($data['jenis']);
            $izin ??= new PengajuanIzin(['id_karyawan' => $pemilik->getKey(), 'status' => StatusPengajuan::Draf]);

            // Prefiks nomor mengikuti jenis, sehingga nomor diterbitkan ulang bila jenis diganti saat revisi.
            if (! $izin->exists || $izin->jenis !== $jenis) {
                $izin->no_pengajuan = $this->nomor->berikutnya($jenis->prefiks());
            }

            $izin->fill($data)->save();

            return $izin;
        }, 3);

        $this->hapusBukti($izin, $hapusBukti);

        foreach ($unggahan as $berkas) {
            $izin->bukti()->create([
                'nama_berkas' => $berkas->getClientOriginalName(),
                'tipe_berkas' => $berkas->getMimeType(),
                'ukuran_kb' => (int) ceil($berkas->getSize() / 1024),
                'path_berkas' => $this->berkas->simpanUpload($berkas, 'bukti'),
            ]);
        }

        if ($kirim) {
            $this->alur->kirim($izin, $pemilik);
        }

        return $izin;
    }

    private function hapusBukti(PengajuanIzin $izin, array $ids): void
    {
        $izin->bukti()->whereKey($ids)->get()->each(function (BuktiIzin $bukti) {
            $this->berkas->hapus($bukti->path_berkas);
            $bukti->delete();
        });
    }
}
