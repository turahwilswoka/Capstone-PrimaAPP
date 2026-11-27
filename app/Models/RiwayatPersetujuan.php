<?php

namespace App\Models;

use App\Enums\Keputusan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RiwayatPersetujuan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'riwayat_persetujuan';

    protected $primaryKey = 'id_riwayat';

    protected $fillable = ['id_lembur', 'id_izin', 'id_dinas', 'id_pelaku', 'tahap', 'keputusan', 'catatan', 'created_at'];

    protected function casts(): array
    {
        return ['keputusan' => Keputusan::class, 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Riwayat adalah jejak audit: hanya boleh bertambah.
        $tolak = fn () => throw new LogicException('Riwayat persetujuan tidak dapat diubah atau dihapus.');
        static::updating($tolak);
        static::deleting($tolak);
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_pelaku');
    }

    public function lembur(): BelongsTo
    {
        return $this->belongsTo(PengajuanLembur::class, 'id_lembur');
    }

    public function izin(): BelongsTo
    {
        return $this->belongsTo(PengajuanIzin::class, 'id_izin');
    }

    public function dinas(): BelongsTo
    {
        return $this->belongsTo(PengajuanDinas::class, 'id_dinas');
    }
}
