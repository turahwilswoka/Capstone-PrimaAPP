<?php

namespace App\Enums;

enum MetodePresensi: string
{
    case Gps = 'gps';
    case QrDinas = 'qr_dinas';

    public function label(): string
    {
        return $this === self::Gps ? 'GPS dan wajah' : 'QR dinas dan wajah';
    }
}
