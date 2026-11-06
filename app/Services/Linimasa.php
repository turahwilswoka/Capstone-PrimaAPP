<?php

namespace App\Services;

use App\Enums\Keputusan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan as Status;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RiwayatPersetujuan;
use App\Support\Format;

/** Menerjemahkan riwayat persetujuan menjadi langkah yang ditampilkan ui.timeline. */
class Linimasa
{
    /** @return list<array{judul: string, sub: ?string, catatan: ?string, keadaan: string}> */
    public function untuk(PengajuanLembur|PengajuanIzin $p): array
    {
        $langkah = $p->riwayat->map(fn (RiwayatPersetujuan $r) => [
            'judul' => $this->judul($r),
            'sub' => trim(($r->pelaku?->nama ?? 'Sistem').' · '.Format::waktu($r->created_at)),
            'catatan' => $r->keputusan === Keputusan::Diketahui ? 'PIC tidak menahan proses.' : $r->catatan,
            'keadaan' => $r->keputusan === Keputusan::Ditolak ? 'gagal' : ($r->keputusan === Keputusan::Dikembalikan ? 'kembali' : 'selesai'),
        ])->all();

        if ($menunggu = $this->langkahMenunggu($p)) {
            $langkah[] = $menunggu;
        }

        return $langkah;
    }

    private function judul(RiwayatPersetujuan $r): string
    {
        $tahap = strtoupper($r->tahap);

        return match ($r->keputusan) {
            Keputusan::Diajukan => 'Diajukan',
            Keputusan::DikirimUlang => 'Dikirim ulang',
            Keputusan::Disetujui => "Disetujui {$tahap}",
            Keputusan::Ditolak => "Ditolak {$tahap}",
            Keputusan::Dikembalikan => "Dikembalikan {$tahap}",
            Keputusan::Diketahui => 'PIC mengetahui',
            Keputusan::NotifikasiTerkirim => 'Notifikasi langsung ke HR terkirim',
        };
    }

    private function langkahMenunggu(PengajuanLembur|PengajuanIzin $p): ?array
    {
        return match ($p->status) {
            Status::MenungguPic => [
                'judul' => 'Menunggu PIC',
                'sub' => $p->karyawan->atasan?->nama,
                'catatan' => null,
                'keadaan' => 'menunggu',
            ],
            Status::MenungguHr => [
                'judul' => $p->isDadakan() ? 'Menunggu keputusan HR' : 'Menunggu HR',
                'sub' => $p->isDadakan()
                    ? 'Keputusan dikirim sebagai notifikasi'
                    : Karyawan::query()->aktif()->where('peran', Peran::Hr)->value('nama').', Admin HR',
                'catatan' => null,
                'keadaan' => 'menunggu',
            ],
            default => null,
        };
    }
}
