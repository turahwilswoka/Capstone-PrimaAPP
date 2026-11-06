<?php

namespace App\Enums;

enum AksiKeputusan: string
{
    case Setujui = 'setujui';
    case Tolak = 'tolak';
    case Kembalikan = 'kembalikan';

    public function keputusan(): Keputusan
    {
        return match ($this) {
            self::Setujui => Keputusan::Disetujui,
            self::Tolak => Keputusan::Ditolak,
            self::Kembalikan => Keputusan::Dikembalikan,
        };
    }

    public function butuhCatatan(): bool
    {
        return $this !== self::Setujui;
    }

    public function pesanCatatanKosong(): string
    {
        return $this === self::Tolak ? 'Alasan wajib diisi.' : 'Catatan revisi wajib diisi.';
    }
}
