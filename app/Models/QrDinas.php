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

    protected $fillable = ['kode', 'id_karyawan', 'id_pembuat', 'jenis_tujuan', 'tujuan', 'keperluan', 'berlaku_mulai', 'berlaku_sampai', 'token_hash', 'token_terenkripsi', 'status', 'dicabut_pada', 'id_dinas'];

    protected $hidden = ['token_hash', 'token_terenkripsi'];

    protected function casts(): array
    {
        return [
            'id_karyawan' => 'integer',
            'id_pembuat' => 'integer',
            'id_dinas' => 'integer',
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

    public function dinas(): BelongsTo
    {
        return $this->belongsTo(PengajuanDinas::class, 'id_dinas');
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

    /** QR lama (sebelum token disimpan terenkripsi) tidak dapat diunduh ulang. */
    public function dapatDiunduh(): bool
    {
        return $this->token_terenkripsi !== null && $this->statusTurunan()->dapatDicabut();
    }

    public function tujuanLengkap(): string
    {
        return $this->tujuan.' ('.$this->jenis_tujuan->label().')';
    }
}
