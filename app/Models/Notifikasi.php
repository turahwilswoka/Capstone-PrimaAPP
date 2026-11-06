<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = ['id_penerima', 'jenis', 'id_referensi', 'judul', 'isi', 'tautan', 'dibaca', 'created_at'];

    protected function casts(): array
    {
        return ['dibaca' => 'boolean', 'created_at' => 'datetime'];
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_penerima');
    }
}
