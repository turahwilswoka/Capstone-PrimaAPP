<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Satu tempat untuk format tanggal Indonesia yang dipakai di seluruh tampilan. */
class Format
{
    /** "Kamis, 22 Oktober 2026" */
    public static function tanggalPanjang(CarbonInterface $t): string
    {
        return $t->locale('id')->translatedFormat('l, j F Y');
    }

    /** "Kamis, 22 Okt 2026" */
    public static function tanggalHari(CarbonInterface $t): string
    {
        return $t->locale('id')->translatedFormat('l, j M Y');
    }

    /** "22 Okt 2026" */
    public static function tanggal(CarbonInterface $t): string
    {
        return $t->locale('id')->translatedFormat('j M Y');
    }

    /** "22 Okt 2026, 16:20" */
    public static function waktu(CarbonInterface $t): string
    {
        return self::tanggal($t).', '.$t->format('H:i');
    }

    /** "26 – 29 Okt 2026", atau satu tanggal bila sama. */
    public static function rentang(CarbonInterface $mulai, CarbonInterface $selesai): string
    {
        if ($mulai->isSameDay($selesai)) {
            return self::tanggal($mulai);
        }
        if ($mulai->isSameMonth($selesai)) {
            return $mulai->format('j').' – '.self::tanggal($selesai);
        }

        return ($mulai->isSameYear($selesai) ? $mulai->locale('id')->translatedFormat('j M') : self::tanggal($mulai)).' – '.self::tanggal($selesai);
    }

    public static function jamDesimal(float $jam): string
    {
        return rtrim(rtrim(number_format($jam, 1, ',', ''), '0'), ',');
    }
}
