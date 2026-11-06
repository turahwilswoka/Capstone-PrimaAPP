<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Layanan Node bersifat tambahan: kegagalannya tidak boleh menggagalkan request pengguna. */
class RealtimeNotifier
{
    private const KUNCI_CACHE = 'realtime-tersedia';

    /** Satu keputusan bisa memberi tahu banyak orang; bila layanan mati, cukup satu kali menunggu timeout. */
    private bool $tidakTerjangkau = false;

    public function emit(string $room, string $event, array $data): void
    {
        if ($this->tidakTerjangkau || ! $this->tersedia()) {
            return;
        }

        try {
            $respons = Http::timeout(2)->connectTimeout(2)
                ->withHeaders(['X-Secret' => (string) config('presensi.realtime.secret')])
                ->post(rtrim((string) config('presensi.realtime.url'), '/').'/emit', compact('room', 'event', 'data'));

            if ($respons->failed()) {
                Log::warning('Realtime menolak event.', ['status' => $respons->status(), 'room' => $room]);
            }
        } catch (Throwable $e) {
            $this->tidakTerjangkau = true;
            Cache::put(self::KUNCI_CACHE, false, 30);
            Log::warning('Layanan realtime tidak terjangkau.', ['pesan' => $e->getMessage(), 'room' => $room]);
        }
    }

    /**
     * Diperiksa di server (hasil disimpan 30 detik) agar browser tidak mencoba menyambung ke layanan yang mati:
     * setiap percobaan gagal tercatat sebagai galat di konsol browser.
     */
    public function tersedia(): bool
    {
        return Cache::remember(self::KUNCI_CACHE, 30, function () {
            $url = parse_url((string) config('presensi.realtime.url'));
            $host = ($url['host'] ?? '') === 'localhost' ? '127.0.0.1' : ($url['host'] ?? '');
            $soket = $host ? @fsockopen($host, $url['port'] ?? 80, $kode, $pesan, 0.3) : false;

            if ($soket) {
                fclose($soket);
            }

            return (bool) $soket;
        });
    }

    /** Format: base64(id.peran.kedaluwarsa).hmacSha256, diverifikasi oleh realtime/server.js. */
    public function token(int $id, string $peran): string
    {
        $isi = base64_encode($id.'.'.$peran.'.'.now()->addHours(12)->timestamp);

        return $isi.'.'.hash_hmac('sha256', $isi, (string) config('presensi.realtime.secret'));
    }
}
