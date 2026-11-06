<?php

namespace App\Services;

use App\Models\LokasiKerja;

class Geofence
{
    private const RADIUS_BUMI_M = 6371000;

    /** Jarak Haversine dalam meter, dibulatkan ke sentimeter agar batas radius bersifat pasti. */
    public function jarak(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round(2 * self::RADIUS_BUMI_M * asin(min(1, sqrt($a))), 2);
    }

    public function dalamRadius(float $jarak, int $radius): bool
    {
        return $jarak <= $radius;
    }

    /** @return array{lokasi: LokasiKerja, jarak: float, sah: bool}|null */
    public function terdekat(float $lat, float $lng): ?array
    {
        $terdekat = LokasiKerja::query()->aktif()->get()
            ->map(fn (LokasiKerja $l) => ['lokasi' => $l, 'jarak' => $this->jarak($lat, $lng, $l->latitude, $l->longitude)])
            ->sortBy('jarak')
            ->first();

        return $terdekat ? [...$terdekat, 'sah' => $this->dalamRadius($terdekat['jarak'], $terdekat['lokasi']->radius_m)] : null;
    }
}
