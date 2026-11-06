<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JadwalLembur extends Model
{
    public $timestamps = false;

    protected $table = 'jadwal_lembur';

    protected $primaryKey = 'id_jadwal';

    protected $fillable = ['id_lembur', 'tanggal', 'jam_mulai', 'jam_selesai'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function jamMulai(): string
    {
        return Str::substr($this->jam_mulai, 0, 5);
    }

    public function jamSelesai(): string
    {
        return Str::substr($this->jam_selesai, 0, 5);
    }

    public function durasiJam(): float
    {
        [$mulaiJam, $mulaiMenit] = explode(':', $this->jam_mulai);
        [$selesaiJam, $selesaiMenit] = explode(':', $this->jam_selesai);

        return (($selesaiJam * 60 + $selesaiMenit) - ($mulaiJam * 60 + $mulaiMenit)) / 60;
    }
}
