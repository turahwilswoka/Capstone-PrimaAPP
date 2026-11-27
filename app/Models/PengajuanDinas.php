<?php

namespace App\Models;

use App\Enums\AksiKeputusan;
use App\Enums\JenisTujuan;
use App\Enums\StatusPengajuan;
use App\Models\Concerns\PunyaAlurPersetujuan;
use App\Models\Contracts\Pengajuan;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Penugasan dinas luar kota atau luar negeri yang harus diketahui dan disetujui HR sebelum QR diterbitkan. */
class PengajuanDinas extends Model implements Pengajuan
{
    use PunyaAlurPersetujuan;

    protected $table = 'pengajuan_dinas';

    protected $primaryKey = 'id_dinas';

    protected $fillable = ['no_pengajuan', 'id_karyawan', 'id_pengaju', 'jenis_tujuan', 'tujuan', 'keperluan', 'tgl_mulai', 'tgl_selesai', 'status', 'diajukan_pada'];

    protected function casts(): array
    {
        return [
            'id_karyawan' => 'integer',
            'id_pengaju' => 'integer',
            'jenis_tujuan' => JenisTujuan::class,
            'tgl_mulai' => 'date',
            'tgl_selesai' => 'date',
            'status' => StatusPengajuan::class,
            'diajukan_pada' => 'datetime',
        ];
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_pengaju');
    }

    public function qr(): HasMany
    {
        return $this->hasMany(QrDinas::class, 'id_dinas')->orderByDesc('kode');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPersetujuan::class, 'id_dinas')->orderBy('created_at')->orderBy('id_riwayat');
    }

    /** PIC melihat dinas timnya dan yang ia ajukan; HR melihat semua. */
    public function scopeTerlihatOleh(Builder $query, Karyawan $pengguna): Builder
    {
        return match (true) {
            $pengguna->isHr() => $query,
            $pengguna->isPic() => $query->where(fn (Builder $q) => $q->where('id_pengaju', $pengguna->getKey())
                ->orWhereHas('karyawan', fn (Builder $k) => $k->where('id_atasan', $pengguna->getKey()))),
            default => $query->where('id_karyawan', $pengguna->getKey()),
        };
    }

    public function labelJenis(): string
    {
        return 'dinas luar';
    }

    public function tujuanLengkap(): string
    {
        return $this->tujuan.' ('.$this->jenis_tujuan->label().')';
    }

    public function rentangTanggal(): string
    {
        return Format::rentang($this->tgl_mulai, $this->tgl_selesai);
    }

    public function jumlahHari(): int
    {
        return (int) $this->tgl_mulai->diffInDays($this->tgl_selesai) + 1;
    }

    /** Periode yang sudah lewat tidak dapat lagi diberi QR. */
    public function sudahBerakhir(): bool
    {
        return $this->tgl_selesai->lt(today());
    }

    public function idPemilik(): int
    {
        return (int) $this->id_pengaju;
    }

    public function pemilik(): Karyawan
    {
        return $this->pengaju;
    }

    public function muatRelasiAlur(): void
    {
        $this->loadMissing('karyawan', 'pengaju');
    }

    public function tahapPengaju(Karyawan $aktor): string
    {
        return $aktor->isHr() ? 'hr' : 'pic';
    }

    /** Dinas luar tidak melewati tahap PIC: pengajunya sudah atasan langsung. */
    public function selaluKeHr(): bool
    {
        return true;
    }

    public function kalimatPengajuan(): string
    {
        return "{$this->pengaju->nama} mengajukan dinas luar {$this->tujuan} untuk {$this->karyawan->nama} ({$this->no_pengajuan}).";
    }

    public function penerimaTambahan(AksiKeputusan $aksi): array
    {
        return $aksi === AksiKeputusan::Setujui && $this->id_karyawan !== $this->id_pengaju ? [$this->karyawan] : [];
    }

    public function tautanAdmin(): string
    {
        return route('admin.dinas.show', $this, false);
    }

    public function tautanPemilik(): string
    {
        return $this->tautanAdmin();
    }
}
