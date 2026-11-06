<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    public static function nilai(string $kunci): ?string
    {
        return static::query()->whereKey($kunci)->value('nilai');
    }

    public static function atur(string $kunci, string $nilai): void
    {
        static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }
}
