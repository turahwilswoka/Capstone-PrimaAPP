<?php

namespace App\Enums;

enum Keputusan: string
{
    case Diajukan = 'diajukan';
    case DikirimUlang = 'dikirim_ulang';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dikembalikan = 'dikembalikan';
    case Diketahui = 'diketahui';
    case NotifikasiTerkirim = 'notifikasi_terkirim';
}
