<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Karyawan extends Authenticatable
{
    use HasFactory;

    protected $table = 'karyawan';

    protected $primaryKey = 'id_karyawan';

    protected $fillable = ['nik', 'nama', 'email', 'password', 'peran', 'jenis', 'jabatan', 'departemen', 'id_atasan', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'aktif' => 'boolean', 'peran' => Peran::class, 'id_atasan' => 'integer'];
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_atasan');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(self::class, 'id_atasan');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'id_karyawan');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_penerima');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeTerlihatOleh(Builder $query, self $pengguna): Builder
    {
        return $pengguna->isHr() ? $query : $query->where('id_atasan', $pengguna->getKey());
    }

    public function isHr(): bool
    {
        return $this->peran === Peran::Hr;
    }

    public function isPic(): bool
    {
        return $this->peran === Peran::Pic;
    }

    public function isKaryawan(): bool
    {
        return $this->peran === Peran::Karyawan;
    }

    public function atasanDari(self $karyawan): bool
    {
        return $this->isPic() && $karyawan->id_atasan === $this->getKey();
    }

    /**
     * Pihak yang berwenang atas dinas luar karyawan ini: PIC atasan langsungnya, atau HR bila yang berangkat adalah PIC
     * (PIC tidak punya atasan PIC, dan tidak boleh mengurus dinasnya sendiri).
     */
    public function penanggungDinasDari(self $karyawan): bool
    {
        return $this->aktif && $karyawan->aktif && ($this->atasanDari($karyawan) || ($this->isHr() && $karyawan->isPic()));
    }

    public function inisial(): string
    {
        return Str::of($this->nama)->explode(' ')->take(2)
            ->map(fn (string $kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('');
    }

    public function labelPeran(): string
    {
        return $this->isPic() ? 'PIC '.$this->departemen : $this->peran->label();
    }
}
