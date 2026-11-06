<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case Draf = 'draf';
    case MenungguPic = 'menunggu_pic';
    case MenungguHr = 'menunggu_hr';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dikembalikan = 'dikembalikan';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::MenungguPic => 'Menunggu PIC',
            self::MenungguHr => 'Menunggu HR',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dikembalikan => 'Dikembalikan',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Draf => 'pencil',
            self::MenungguPic, self::MenungguHr => 'clock',
            self::Disetujui => 'check',
            self::Ditolak => 'x',
            self::Dikembalikan => 'undo-2',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'netral',
            self::MenungguPic, self::MenungguHr => 'warn',
            self::Disetujui => 'ok',
            self::Ditolak => 'bad',
            self::Dikembalikan => 'info',
        };
    }

    public function dapatDiubahPemilik(): bool
    {
        return $this === self::Draf || $this === self::Dikembalikan;
    }

    public function menunggu(): bool
    {
        return $this === self::MenungguPic || $this === self::MenungguHr;
    }
}
