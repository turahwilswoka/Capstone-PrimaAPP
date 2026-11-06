<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Enums\StatusPengajuan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Tab status, rentang tanggal, departemen, dan pencarian yang sama untuk daftar lembur dan izin. */
trait MemfilterPengajuan
{
    /** @return array{0: ?string, 1: ?string} Bawaan bulan berjalan; saat mencari, semua bulan agar pengajuan lama tetap ditemukan. */
    private function rentang(Request $request): array
    {
        $mencari = $request->filled('q');

        return [
            $request->query('dari', $mencari ? null : now()->startOfMonth()->toDateString()),
            $request->query('sampai', $mencari ? null : now()->endOfMonth()->toDateString()),
        ];
    }

    private function filterDasar(Builder $query, Request $request): Builder
    {
        [$dari, $sampai] = $this->rentang($request);

        return $query->telahDikirim()->terlihatOleh($request->user())
            ->when($dari, fn ($q) => $q->whereDate('diajukan_pada', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('diajukan_pada', '<=', $sampai))
            ->when($request->query('departemen'), fn ($q, $d) => $q->whereHas('karyawan', fn ($k) => $k->where('departemen', $d)));
    }

    private function jumlahPerStatus(Builder $query): Collection
    {
        return $query->clone()->toBase()->reorder()->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
    }

    private function saringStatus(Builder $query, ?string $status): Builder
    {
        return $query->when(StatusPengajuan::tryFrom((string) $status), fn ($q, $s) => $q->where('status', $s));
    }

    private function daftarDepartemen(Request $request): Collection
    {
        return Karyawan::query()->terlihatOleh($request->user())->distinct()->orderBy('departemen')->pluck('departemen');
    }
}
