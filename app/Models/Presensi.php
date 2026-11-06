<?php

namespace App\Models;

use App\Enums\JenisPresensi;
use App\Enums\MetodePresensi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    public $timestamps = false;

    protected $table = 'presensi';

    protected $primaryKey = 'id_presensi';

    protected $fillable = ['id_karyawan', 'id_lokasi', 'id_qr', 'tanggal', 'waktu', 'jenis', 'metode', 'latitude', 'longitude', 'jarak_m', 'path_foto', 'hasil_wajah', 'terlambat'];

    protected function casts(): array
    {
        return [
            'id_karyawan' => 'integer',
            'tanggal' => 'date',
            'waktu' => 'datetime',
            'jenis' => JenisPresensi::class,
            'metode' => MetodePresensi::class,
            'jarak_m' => 'float',
            'terlambat' => 'boolean',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(LokasiKerja::class, 'id_lokasi');
    }

    public function qr(): BelongsTo
    {
        return $this->belongsTo(QrDinas::class, 'id_qr');
    }

    public function isDinas(): bool
    {
        return $this->metode === MetodePresensi::QrDinas;
    }
}
