<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\Notifikasi;

class NotifikasiService
{
    public function __construct(private RealtimeNotifier $realtime) {}

    public function kirim(Karyawan $penerima, string $jenis, string $judul, string $isi, ?string $tautan = null, ?int $idReferensi = null): Notifikasi
    {
        $notifikasi = Notifikasi::create([
            'id_penerima' => $penerima->getKey(),
            'jenis' => $jenis,
            'id_referensi' => $idReferensi,
            'judul' => $judul,
            'isi' => $isi,
            'tautan' => $tautan,
        ]);

        $this->realtime->emit('user:'.$penerima->getKey(), 'notif', [
            'jenis' => $jenis,
            'judul' => $judul,
            'isi' => $isi,
            'tautan' => $tautan,
            'waktu' => now()->format('H:i'),
            'belum_dibaca' => $this->jumlahBelumDibaca($penerima),
        ]);

        return $notifikasi;
    }

    /** Membuka halaman yang dituju notifikasi sama dengan membacanya, sehingga lonceng dan banner ikut bersih. */
    public function tandaiDibacaUntuk(Karyawan $penerima, string $tautan): void
    {
        $penerima->notifikasi()->where('tautan', $tautan)->where('dibaca', false)->update(['dibaca' => true]);
    }

    public function jumlahBelumDibaca(Karyawan $penerima): int
    {
        return Notifikasi::query()->where('id_penerima', $penerima->getKey())->where('dibaca', false)->count();
    }
}
