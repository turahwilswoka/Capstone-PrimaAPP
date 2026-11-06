<?php

namespace Tests\Feature;

use App\Models\LokasiKerja;
use App\Services\Geofence;
use Tests\TestCase;

class GeofenceTest extends TestCase
{
    /** Satu meter ke arah utara dalam derajat, untuk bumi berjari-jari 6.371 km. */
    private const DERAJAT_PER_METER = 1 / 111194.92664;

    private Geofence $geofence;

    protected function setUp(): void
    {
        parent::setUp();
        $this->geofence = new Geofence;
    }

    public function test_jarak_titik_yang_sama_adalah_nol(): void
    {
        $this->assertSame(0.0, $this->geofence->jarak(-6.2, 106.8, -6.2, 106.8));
    }

    public function test_tepat_25_meter_masih_sah(): void
    {
        $jarak = $this->geofence->jarak(-6.2, 106.8, -6.2 + 25 * self::DERAJAT_PER_METER, 106.8);

        $this->assertSame(25.0, $jarak);
        $this->assertTrue($this->geofence->dalamRadius($jarak, 25));
    }

    public function test_26_meter_ditolak(): void
    {
        $jarak = $this->geofence->jarak(-6.2, 106.8, -6.2 + 26 * self::DERAJAT_PER_METER, 106.8);

        $this->assertSame(26.0, $jarak);
        $this->assertFalse($this->geofence->dalamRadius($jarak, 25));
    }

    public function test_nilai_referensi_dua_titik_diketahui(): void
    {
        // Satu derajat bujur di khatulistiwa.
        $this->assertEqualsWithDelta(111194.93, $this->geofence->jarak(0, 0, 0, 1), 0.01);
        // London ke Paris, sekitar 343,6 km.
        $this->assertEqualsWithDelta(343556, $this->geofence->jarak(51.5074, -0.1278, 48.8566, 2.3522), 500);
    }

    public function test_memilih_lokasi_aktif_terdekat_dan_mengabaikan_yang_nonaktif(): void
    {
        LokasiKerja::create(['nama' => 'Dekat Nonaktif', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_m' => 25, 'aktif' => false]);
        LokasiKerja::create(['nama' => 'Jauh', 'latitude' => -7.0, 'longitude' => 107.0, 'radius_m' => 25, 'aktif' => true]);

        $hasil = $this->geofence->terdekat(-6.2, 106.8);

        $this->assertSame('Area Produksi A', $hasil['lokasi']->nama);
        $this->assertTrue($hasil['sah']);
    }
}
