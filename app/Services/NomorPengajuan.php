<?php

namespace App\Services;

use App\Models\PengajuanDinas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\QrDinas;

class NomorPengajuan
{
    /** Harus dipanggil di dalam DB::transaction agar kunci baris bertahan sampai nomor tersimpan. */
    public function berikutnya(string $prefiks): string
    {
        [$model, $kolom] = match ($prefiks) {
            'LMB' => [PengajuanLembur::class, 'no_pengajuan'],
            'IZN', 'SKT', 'CUT' => [PengajuanIzin::class, 'no_pengajuan'],
            'DNS' => [PengajuanDinas::class, 'no_pengajuan'],
            'DL' => [QrDinas::class, 'kode'],
        };

        $awalan = $prefiks.'-'.now()->format('ym').'-';

        $terakhir = $model::query()->where($kolom, 'like', $awalan.'%')
            ->orderByDesc($kolom)->lockForUpdate()->value($kolom);

        $urut = $terakhir ? (int) substr($terakhir, -4) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
