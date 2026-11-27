<?php

namespace App\Models\Concerns;

use App\Enums\AksiKeputusan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Perilaku bersama pengajuan agar satu mesin status dapat melayani lembur, izin, dan dinas luar. */
trait PunyaAlurPersetujuan
{
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan');
    }

    public function scopeTerlihatOleh(Builder $query, Karyawan $pengguna): Builder
    {
        return match (true) {
            $pengguna->isHr() => $query,
            $pengguna->isPic() => $query->whereHas('karyawan', fn (Builder $q) => $q->where('id_atasan', $pengguna->getKey())),
            default => $query->where('id_karyawan', $pengguna->getKey()),
        };
    }

    /** Daftar persetujuan tidak menampilkan draf karena belum dikirim oleh pemiliknya. */
    public function scopeTelahDikirim(Builder $query): Builder
    {
        return $query->where('status', '!=', 'draf');
    }

    public function isDadakan(): bool
    {
        return (bool) ($this->is_dadakan ?? false);
    }

    public function idPemilik(): int
    {
        return (int) $this->id_karyawan;
    }

    public function pemilik(): Karyawan
    {
        return $this->karyawan;
    }

    public function muatRelasiAlur(): void
    {
        $this->loadMissing('karyawan.atasan');
    }

    public function tahapPengaju(Karyawan $aktor): string
    {
        return 'karyawan';
    }

    public function selaluKeHr(): bool
    {
        return false;
    }

    public function kalimatPengajuan(): string
    {
        return "{$this->karyawan->nama} mengajukan {$this->no_pengajuan}.";
    }

    public function penerimaTambahan(AksiKeputusan $aksi): array
    {
        return [];
    }
}
