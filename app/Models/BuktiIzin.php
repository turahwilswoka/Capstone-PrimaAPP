<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BuktiIzin extends Model
{
    public $timestamps = false;

    protected $table = 'bukti_izin';

    protected $primaryKey = 'id_bukti';

    protected $fillable = ['id_izin', 'nama_berkas', 'tipe_berkas', 'ukuran_kb', 'path_berkas'];

    public function izin(): BelongsTo
    {
        return $this->belongsTo(PengajuanIzin::class, 'id_izin');
    }

    public function isGambar(): bool
    {
        return Str::startsWith($this->tipe_berkas, 'image/');
    }

    public function labelTipe(): string
    {
        return $this->tipe_berkas === 'application/pdf' ? 'PDF' : ($this->tipe_berkas === 'image/png' ? 'PNG' : 'JPG');
    }

    public function labelUkuran(): string
    {
        return $this->ukuran_kb >= 1024
            ? str_replace('.', ',', (string) round($this->ukuran_kb / 1024, 1)).' MB'
            : $this->ukuran_kb.' KB';
    }
}
