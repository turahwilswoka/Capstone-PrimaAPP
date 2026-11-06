<?php

namespace App\Services;

use App\Enums\AksiKeputusan;
use App\Enums\Keputusan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan as Status;
use App\Exceptions\TransisiTidakSah;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\Pengaturan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Satu mesin status untuk pengajuan lembur dan izin (bagian 5.1). */
class AlurPersetujuan
{
    public function __construct(private NotifikasiService $notifikasi) {}

    public function kirim(PengajuanLembur|PengajuanIzin $p, Karyawan $aktor): void
    {
        if ($p->id_karyawan !== $aktor->getKey() || ! $p->status->dapatDiubahPemilik()) {
            throw new TransisiTidakSah;
        }

        $keputusan = $p->status === Status::Dikembalikan ? Keputusan::DikirimUlang : Keputusan::Diajukan;
        $p->loadMissing('karyawan.atasan');
        $tujuan = $this->tahapPertama($p);

        DB::transaction(function () use ($p, $aktor, $keputusan, $tujuan) {
            $p->update(['status' => $tujuan, 'diajukan_pada' => now()]);
            $this->catat($p, $aktor, 'karyawan', $keputusan);

            if ($p->isDadakan()) {
                $this->catatDadakan($p);
            }
        });

        $p->isDadakan() ? $this->beritahuDadakan($p) : $this->beritahuTahapBaru($p);
    }

    public function putuskan(PengajuanLembur|PengajuanIzin $p, Karyawan $aktor, AksiKeputusan $aksi, ?string $catatan = null): void
    {
        $catatan = trim((string) $catatan) ?: null;

        if ($aksi->butuhCatatan() && ! $catatan) {
            throw ValidationException::withMessages(['catatan' => $aksi->pesanCatatanKosong()]);
        }

        $p->loadMissing('karyawan');
        $tahap = $this->tahapPemutus($p, $aktor);
        $status = match ($aksi) {
            AksiKeputusan::Setujui => $tahap === 'pic' ? Status::MenungguHr : Status::Disetujui,
            AksiKeputusan::Tolak => Status::Ditolak,
            AksiKeputusan::Kembalikan => Status::Dikembalikan,
        };

        DB::transaction(function () use ($p, $aktor, $tahap, $aksi, $catatan, $status) {
            $p->update(['status' => $status]);
            $this->catat($p, $aktor, $tahap, $aksi->keputusan(), $catatan);
        });

        $this->beritahuPemilik($p, $tahap, $aksi, $catatan);

        if ($status === Status::MenungguHr) {
            $this->beritahuTahapBaru($p);
        }
    }

    public function tahapPertama(PengajuanLembur|PengajuanIzin $p): Status
    {
        $langsungHr = $p->isDadakan()
            || Pengaturan::nilai('alur_persetujuan') === 'hr_saja'
            || ! ($p->karyawan->atasan?->aktif && $p->karyawan->atasan->isPic());

        return $langsungHr ? Status::MenungguHr : Status::MenungguPic;
    }

    private function tahapPemutus(PengajuanLembur|PengajuanIzin $p, Karyawan $aktor): string
    {
        return match (true) {
            $p->status === Status::MenungguPic && $aktor->atasanDari($p->karyawan) => 'pic',
            $p->status === Status::MenungguHr && $aktor->isHr() => 'hr',
            default => throw new TransisiTidakSah,
        };
    }

    private function catat(PengajuanLembur|PengajuanIzin $p, ?Karyawan $pelaku, string $tahap, Keputusan $keputusan, ?string $catatan = null): void
    {
        $p->riwayat()->create([
            'id_pelaku' => $pelaku?->getKey(),
            'tahap' => $tahap,
            'keputusan' => $keputusan,
            'catatan' => $catatan,
        ]);
    }

    private function catatDadakan(PengajuanLembur $p): void
    {
        $this->catat($p, $this->akunHr()->first(), 'sistem', Keputusan::NotifikasiTerkirim);

        if ($pic = $p->karyawan->atasan) {
            $this->catat($p, $pic, 'pic', Keputusan::Diketahui);
        }
    }

    private function beritahuDadakan(PengajuanLembur $p): void
    {
        $nama = $p->karyawan->nama;
        $isi = "Lembur dadakan {$nama}, {$p->no_pengajuan}.";

        foreach ($this->akunHr() as $hr) {
            $this->notifikasi->kirim($hr, 'lembur_dadakan', 'Lembur dadakan baru', $isi, $this->tautanAdmin($p), $p->getKey());
        }

        if ($pic = $p->karyawan->atasan) {
            $this->notifikasi->kirim($pic, 'lembur_dadakan_info', 'Lembur dadakan tim Anda', $isi.' Tidak menahan proses.', $this->tautanAdmin($p), $p->getKey());
        }
    }

    private function beritahuTahapBaru(PengajuanLembur|PengajuanIzin $p): void
    {
        $penerima = $p->status === Status::MenungguHr
            ? $this->akunHr()
            : new Collection([$p->karyawan->atasan()->first()]);
        $isi = "{$p->karyawan->nama} mengajukan {$p->no_pengajuan}.";

        foreach ($penerima->filter() as $orang) {
            $this->notifikasi->kirim($orang, 'pengajuan_masuk', 'Pengajuan '.$p->labelJenis().' menunggu keputusan', $isi, $this->tautanAdmin($p), $p->getKey());
        }
    }

    private function beritahuPemilik(PengajuanLembur|PengajuanIzin $p, string $tahap, AksiKeputusan $aksi, ?string $catatan): void
    {
        $oleh = strtoupper($tahap);
        $isi = match ($aksi) {
            AksiKeputusan::Setujui => "{$p->no_pengajuan} disetujui {$oleh}.",
            AksiKeputusan::Tolak => "{$p->no_pengajuan} ditolak {$oleh}: {$catatan}",
            AksiKeputusan::Kembalikan => "{$p->no_pengajuan} dikembalikan {$oleh}: {$catatan}",
        };

        $tautan = route($p instanceof PengajuanLembur ? 'm.lembur.show' : 'm.izin.show', $p, false);
        $this->notifikasi->kirim($p->karyawan, 'status_pengajuan', 'Status pengajuan berubah', mb_strimwidth($isi, 0, 250, '...'), $tautan, $p->getKey());
    }

    private function akunHr(): Collection
    {
        return Karyawan::query()->aktif()->where('peran', Peran::Hr)->orderBy('id_karyawan')->get();
    }

    private function tautanAdmin(PengajuanLembur|PengajuanIzin $p): string
    {
        return route($p instanceof PengajuanLembur ? 'admin.lembur.show' : 'admin.izin.show', $p, false);
    }
}
