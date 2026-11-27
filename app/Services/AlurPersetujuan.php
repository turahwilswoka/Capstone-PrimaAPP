<?php

namespace App\Services;

use App\Enums\AksiKeputusan;
use App\Enums\Keputusan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan as Status;
use App\Exceptions\TransisiTidakSah;
use App\Models\Contracts\Pengajuan;
use App\Models\Karyawan;
use App\Models\PengajuanLembur;
use App\Models\Pengaturan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Satu mesin status untuk pengajuan lembur, izin, dan dinas luar (bagian 5.1). */
class AlurPersetujuan
{
    public function __construct(private NotifikasiService $notifikasi) {}

    public function kirim(Pengajuan $p, Karyawan $aktor): void
    {
        if ($p->idPemilik() !== $aktor->getKey() || ! $p->status->dapatDiubahPemilik()) {
            throw new TransisiTidakSah;
        }

        $keputusan = $p->status === Status::Dikembalikan ? Keputusan::DikirimUlang : Keputusan::Diajukan;
        $p->muatRelasiAlur();
        $tujuan = $this->tahapPertama($p);

        DB::transaction(function () use ($p, $aktor, $keputusan, $tujuan) {
            $p->update(['status' => $tujuan, 'diajukan_pada' => now()]);
            $this->catat($p, $aktor, $p->tahapPengaju($aktor), $keputusan);

            if ($p->isDadakan()) {
                $this->catatDadakan($p);
            }
        });

        $p->isDadakan() ? $this->beritahuDadakan($p) : $this->beritahuTahapBaru($p, $aktor);
    }

    public function putuskan(Pengajuan $p, Karyawan $aktor, AksiKeputusan $aksi, ?string $catatan = null): void
    {
        $catatan = trim((string) $catatan) ?: null;

        if ($aksi->butuhCatatan() && ! $catatan) {
            throw ValidationException::withMessages(['catatan' => $aksi->pesanCatatanKosong()]);
        }

        $p->muatRelasiAlur();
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

        $this->beritahuPemilik($p, $aktor, $tahap, $aksi, $catatan);

        if ($status === Status::MenungguHr) {
            $this->beritahuTahapBaru($p, $aktor);
        }
    }

    public function tahapPertama(Pengajuan $p): Status
    {
        $langsungHr = $p->selaluKeHr()
            || $p->isDadakan()
            || Pengaturan::nilai('alur_persetujuan') === 'hr_saja'
            || ! ($p->karyawan->atasan?->aktif && $p->karyawan->atasan->isPic());

        return $langsungHr ? Status::MenungguHr : Status::MenungguPic;
    }

    private function tahapPemutus(Pengajuan $p, Karyawan $aktor): string
    {
        return match (true) {
            $p->status === Status::MenungguPic && $aktor->atasanDari($p->karyawan) => 'pic',
            $p->status === Status::MenungguHr && $aktor->isHr() => 'hr',
            default => throw new TransisiTidakSah,
        };
    }

    private function catat(Pengajuan $p, ?Karyawan $pelaku, string $tahap, Keputusan $keputusan, ?string $catatan = null): void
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
            $this->notifikasi->kirim($hr, 'lembur_dadakan', 'Lembur dadakan baru', $isi, $p->tautanAdmin(), $p->getKey());
        }

        if ($pic = $p->karyawan->atasan) {
            $this->notifikasi->kirim($pic, 'lembur_dadakan_info', 'Lembur dadakan tim Anda', $isi.' Tidak menahan proses.', $p->tautanAdmin(), $p->getKey());
        }
    }

    /** Pelaku sendiri tidak diberi tahu atas tindakannya, mis. HR yang mengajukan dinas luar untuk PIC. */
    private function beritahuTahapBaru(Pengajuan $p, Karyawan $aktor): void
    {
        $penerima = $p->status === Status::MenungguHr
            ? $this->akunHr()
            : new Collection([$p->karyawan->atasan]);

        foreach ($penerima->filter()->reject(fn (Karyawan $orang) => $orang->is($aktor)) as $orang) {
            $this->notifikasi->kirim($orang, 'pengajuan_masuk', 'Pengajuan '.$p->labelJenis().' menunggu keputusan', $p->kalimatPengajuan(), $p->tautanAdmin(), $p->getKey());
        }
    }

    private function beritahuPemilik(Pengajuan $p, Karyawan $aktor, string $tahap, AksiKeputusan $aksi, ?string $catatan): void
    {
        $oleh = strtoupper($tahap);
        $isi = match ($aksi) {
            AksiKeputusan::Setujui => "{$p->no_pengajuan} disetujui {$oleh}.",
            AksiKeputusan::Tolak => "{$p->no_pengajuan} ditolak {$oleh}: {$catatan}",
            AksiKeputusan::Kembalikan => "{$p->no_pengajuan} dikembalikan {$oleh}: {$catatan}",
        };

        $penerima = collect([$p->pemilik(), ...$p->penerimaTambahan($aksi)])->unique('id_karyawan')
            ->reject(fn (Karyawan $orang) => $orang->is($aktor));

        foreach ($penerima as $orang) {
            $tautan = $orang->is($p->pemilik()) ? $p->tautanPemilik() : $p->tautanAdmin();
            $this->notifikasi->kirim($orang, 'status_pengajuan', 'Status pengajuan berubah', mb_strimwidth($isi, 0, 250, '...'), $tautan, $p->getKey());
        }
    }

    private function akunHr(): Collection
    {
        return Karyawan::query()->aktif()->where('peran', Peran::Hr)->orderBy('id_karyawan')->get();
    }
}
