<?php

namespace App\Models;

use App\Enums\JenisTujuan;
use App\Enums\StatusQr;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrDinas extends Model
{
    public $timestamps = false;

    protected $table = 'qr_dinas';

    protected $primaryKey = 'id_qr';

    protected $fillable = ['kode', 'id_karyawan', 'id_pembuat', 'jenis_tujuan', 'tujuan', 'keperluan', 'berlaku_mulai', 'berlaku_sampai', 'token_hash', 'status', 'dicabut_pada'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'id_karyawan' => 'integer',
            'id_pembuat' => 'integer',
            'jenis_tujuan' => JenisTujuan::class,
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
            'dicabut_pada' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_pembuat');
    }

    public function statusTurunan(): StatusQr
    {
        $hariIni = today();

        return match (true) {
            $this->status === 'dicabut' => StatusQr::Dicabut,
            $hariIni->lt($this->berlaku_mulai) => StatusQr::Terjadwal,
            $hariIni->gt($this->berlaku_sampai) => StatusQr::Kedaluwarsa,
            default => StatusQr::Aktif,
        };
    }

    public function tujuanLengkap(): string
    {
        return $this->tujuan.' ('.$this->jenis_tujuan->label().')';
    }
}
