<?php

namespace Database\Seeders;

use App\Models\LokasiKerja;
use Illuminate\Database\Seeder;

class LokasiSeeder extends Seeder
{
    /** Koordinat placeholder: HR mengubahnya lewat Pengaturan agar sesuai lokasi uji. */
    public function run(): void
    {
        foreach ([
            ['Area Produksi A', -6.2000000, 106.8166660],
            ['Area Finishing', -6.2004000, 106.8170000],
            ['Gudang Material', -6.2008000, 106.8174000],
            ['Area Pengecatan', -6.2012000, 106.8178000],
        ] as [$nama, $lat, $lng]) {
            LokasiKerja::create(['nama' => $nama, 'latitude' => $lat, 'longitude' => $lng, 'radius_m' => 25, 'aktif' => true]);
        }
    }
}
