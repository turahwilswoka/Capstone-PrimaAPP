<?php

namespace App\Enums;

enum StatusQr: string
{
    case Aktif = 'aktif';
    case Terjadwal = 'terjadwal';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dicabut = 'dicabut';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Terjadwal => 'Terjadwal',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dicabut => 'Dicabut',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Aktif => 'check',
            self::Terjadwal => 'clock',
            self::Kedaluwarsa => 'minus',
            self::Dicabut => 'x',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Aktif => 'ok',
            self::Terjadwal => 'info',
            self::Kedaluwarsa => 'netral',
            self::Dicabut => 'bad',
        };
    }

    public function dapatDicabut(): bool
    {
        return $this === self::Aktif || $this === self::Terjadwal;
    }
}
