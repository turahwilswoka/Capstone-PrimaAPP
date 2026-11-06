<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /** @param iterable<array<int, scalar|null>> $baris */
    public static function unduh(string $nama, array $kepala, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($kepala, $baris) {
            $keluaran = fopen('php://output', 'w');
            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, $kepala, ',', '"', '');

            foreach ($baris as $b) {
                fputcsv($keluaran, array_map(self::aman(...), $b), ',', '"', '');
            }

            fclose($keluaran);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Mencegah formula injection saat CSV dibuka di spreadsheet. */
    private static function aman(mixed $nilai): mixed
    {
        return is_string($nilai) && preg_match('/^[=+\-@\t\r]/', $nilai) ? "'".$nilai : $nilai;
    }
}
