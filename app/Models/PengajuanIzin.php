<?php

namespace App\Models;

use App\Enums\JenisIzin;
use App\Enums\StatusPengajuan;
use App\Models\Concerns\PunyaAlurPersetujuan;
use App\Models\Contracts\Pengajuan;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanIzin extends Model implements Pengajuan
{
    use PunyaAlurPersetujuan;

    protected $table = 'pengajuan_izin';

    protected $primaryKey = 'id_izin';

    protected $fillable = ['no_pengajuan', 'id_karyawan', 'jenis', 'tgl_mulai', 'tgl_selesai', 'alasan', 'status', 'diajukan_pada'];

    protected function casts(): array
    {
        return [
            'id_karyawan' => 'integer',
            'jenis' => JenisIzin::class,
            'tgl_mulai' => 'date',
            'tgl_selesai' => 'date',
            'status' => StatusPengajuan::class,
            'diajukan_pada' => 'datetime',
        ];
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(BuktiIzin::class, 'id_izin');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPersetujuan::class, 'id_izin')->orderBy('created_at')->orderBy('id_riwayat');
    }

    public function labelJenis(): string
    {
        return strtolower($this->jenis->label());
    }

    public function tautanAdmin(): string
    {
        return route('admin.izin.show', $this, false);
    }

    public function tautanPemilik(): string
    {
        return route('m.izin.show', $this, false);
    }

    public function jumlahHari(): int
    {
        return $this->tgl_mulai && $this->tgl_selesai
            ? (int) $this->tgl_mulai->diffInDays($this->tgl_selesai) + 1
            : 0;
    }

    public function rentangTanggal(): string
    {
        return $this->tgl_mulai && $this->tgl_selesai ? Format::rentang($this->tgl_mulai, $this->tgl_selesai) : 'Tanggal belum diisi';
    }
}
