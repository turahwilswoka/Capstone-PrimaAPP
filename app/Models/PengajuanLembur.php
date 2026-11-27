<?php

namespace App\Models;

use App\Enums\JenisHari;
use App\Enums\StatusPengajuan;
use App\Models\Concerns\PunyaAlurPersetujuan;
use App\Models\Contracts\Pengajuan;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanLembur extends Model implements Pengajuan
{
    use PunyaAlurPersetujuan;

    protected $table = 'pengajuan_lembur';

    protected $primaryKey = 'id_lembur';

    protected $fillable = ['no_pengajuan', 'id_karyawan', 'no_po', 'id_lokasi', 'jenis_hari', 'uraian', 'is_dadakan', 'alasan_mendesak', 'status', 'diajukan_pada'];

    protected function casts(): array
    {
        return [
            'id_karyawan' => 'integer',
            'jenis_hari' => JenisHari::class,
            'is_dadakan' => 'boolean',
            'status' => StatusPengajuan::class,
            'diajukan_pada' => 'datetime',
        ];
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(LokasiKerja::class, 'id_lokasi');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalLembur::class, 'id_lembur')->orderBy('tanggal')->orderBy('jam_mulai');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPersetujuan::class, 'id_lembur')->orderBy('created_at')->orderBy('id_riwayat');
    }

    public function labelJenis(): string
    {
        return 'lembur';
    }

    public function tautanAdmin(): string
    {
        return route('admin.lembur.show', $this, false);
    }

    public function tautanPemilik(): string
    {
        return route('m.lembur.show', $this, false);
    }

    public function rentangTanggal(): string
    {
        $pertama = $this->jadwal->first()?->tanggal;
        $terakhir = $this->jadwal->last()?->tanggal;

        return $pertama ? Format::rentang($pertama, $terakhir) : '-';
    }

    /** Ringkas jam untuk daftar: satu nilai bila semua baris sama, "beragam" bila tidak. */
    public function rentangJam(): string
    {
        $unik = $this->jadwal->map(fn (JadwalLembur $j) => $j->jamMulai().' – '.$j->jamSelesai())->unique();

        return match ($unik->count()) {
            0 => '-',
            1 => $unik->first(),
            default => 'Jam beragam',
        };
    }
}
