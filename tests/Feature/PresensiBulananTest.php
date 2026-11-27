<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Services\PresensiBulanan;
use Carbon\Carbon;
use Tests\TestCase;

/** Visualisasi presensi per bulan di dashboard. Waktu uji: Kamis 22 Oktober 2026, jadi Oktober punya 16 hari kerja berjalan. */
class PresensiBulananTest extends TestCase
{
    private function hadir(Karyawan $k, string $tanggal, bool $terlambat = false, string $metode = 'gps'): void
    {
        Presensi::create([
            'id_karyawan' => $k->getKey(), 'id_lokasi' => $this->lokasi->getKey(), 'tanggal' => $tanggal,
            'waktu' => $tanggal.($terlambat ? ' 08:10:00' : ' 07:55:00'), 'jenis' => 'masuk', 'metode' => $metode,
            'latitude' => -6.2, 'longitude' => 106.8, 'jarak_m' => 1, 'path_foto' => 'foto/x.enc', 'hasil_wajah' => 'berhasil', 'terlambat' => $terlambat,
        ]);
    }

    private function siapkanData(): void
    {
        $this->hadir($this->karyawan, '2026-10-20');
        $this->hadir($this->karyawan, '2026-10-21', terlambat: true);
        $this->hadir($this->karyawanLain, '2026-10-20');
        // Presensi pulang tidak boleh dihitung sebagai hadir.
        Presensi::create([
            'id_karyawan' => $this->karyawan->getKey(), 'id_lokasi' => $this->lokasi->getKey(), 'tanggal' => '2026-10-20', 'waktu' => '2026-10-20 17:05:00',
            'jenis' => 'pulang', 'metode' => 'gps', 'latitude' => -6.2, 'longitude' => 106.8, 'jarak_m' => 1, 'path_foto' => 'foto/x.enc', 'hasil_wajah' => 'berhasil', 'terlambat' => false,
        ]);
    }

    public function test_ringkasan_bulan_untuk_hr_menghitung_semua_karyawan(): void
    {
        $this->siapkanData();

        $data = app(PresensiBulanan::class)->untuk($this->hr, '2026-10');

        // Karyawan aktif: hr, pic, picLain, karyawan, karyawanLain.
        $this->assertSame(5, $data['jumlahTim']);
        $this->assertSame(16, $data['ringkas']['hariKerja']);
        $this->assertSame(3, $data['ringkas']['hadir']);
        $this->assertSame(1, $data['ringkas']['terlambat']);
        $this->assertSame(0.2, $data['ringkas']['rataRata']);
        $this->assertSame(3.8, $data['ringkas']['tingkat']);
    }

    public function test_pic_hanya_menghitung_timnya(): void
    {
        $this->siapkanData();

        $data = app(PresensiBulanan::class)->untuk($this->pic, '2026-10');

        $this->assertSame(1, $data['jumlahTim']);
        $this->assertSame(2, $data['ringkas']['hadir']);
        $this->assertSame(1, $data['ringkas']['terlambat']);
        $this->assertSame(12.5, $data['ringkas']['tingkat']);
    }

    public function test_harian_hanya_memuat_hari_kerja_yang_sudah_berjalan_dengan_rincian_tepat_dan_terlambat(): void
    {
        $this->siapkanData();

        $harian = collect(app(PresensiBulanan::class)->untuk($this->hr, '2026-10')['harian'])
            ->keyBy(fn ($h) => $h['tanggal']->toDateString());

        $this->assertCount(16, $harian);
        $this->assertFalse($harian->has('2026-10-03'), 'Sabtu tanpa presensi tidak ditampilkan.');
        $this->assertFalse($harian->has('2026-10-23'), 'Hari yang belum berjalan tidak ditampilkan.');
        $this->assertSame(2, $harian['2026-10-20']['hadir']);
        $this->assertSame(2, $harian['2026-10-20']['tepat']);
        $this->assertSame(1, $harian['2026-10-21']['terlambat']);
        $this->assertSame(0, $harian['2026-10-21']['tepat']);
        $this->assertEqualsWithDelta(40.0, $harian['2026-10-20']['persenTepat'], 0.01);
        $this->assertEqualsWithDelta(20.0, $harian['2026-10-21']['persenTerlambat'], 0.01);
    }

    public function test_presensi_akhir_pekan_ikut_tampil_tetapi_tidak_menambah_hari_kerja(): void
    {
        $this->hadir($this->karyawan, '2026-10-17');

        $data = app(PresensiBulanan::class)->untuk($this->hr, '2026-10');
        $akhirPekan = collect($data['harian'])->firstWhere(fn ($h) => $h['tanggal']->toDateString() === '2026-10-17');

        $this->assertNotNull($akhirPekan);
        $this->assertFalse($akhirPekan['kerja']);
        $this->assertSame(16, $data['ringkas']['hariKerja']);
        $this->assertSame(1, $data['ringkas']['hadir']);
    }

    public function test_presensi_dinas_luar_dihitung_terpisah(): void
    {
        $this->hadir($this->karyawan, '2026-10-20', metode: 'qr_dinas');
        $this->hadir($this->karyawanLain, '2026-10-20');

        $ringkas = app(PresensiBulanan::class)->untuk($this->hr, '2026-10')['ringkas'];

        $this->assertSame(2, $ringkas['hadir']);
        $this->assertSame(1, $ringkas['dinas']);
    }

    public function test_tren_enam_bulan_berakhir_di_bulan_terpilih(): void
    {
        $this->hadir($this->karyawan, '2026-08-17');
        $this->hadir($this->karyawan, '2026-08-18');
        $this->siapkanData();

        $tren = app(PresensiBulanan::class)->untuk($this->hr, '2026-10')['tren'];

        $this->assertCount(6, $tren);
        $this->assertSame(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'], array_map(fn ($t) => $t['bulan']->format('Y-m'), $tren));
        $this->assertSame([false, false, false, false, false, true], array_column($tren, 'dipilih'));
        $this->assertSame(2, $tren[3]['hadir']);
        $this->assertSame(0, $tren[4]['hadir']);
        $this->assertSame(3, $tren[5]['hadir']);
    }

    public function test_bulan_lampau_dihitung_penuh_dan_bulan_depan_tidak_tersedia(): void
    {
        $data = app(PresensiBulanan::class)->untuk($this->hr, '2026-09');

        $this->assertSame(22, $data['ringkas']['hariKerja']);
        $this->assertSame('2026-08', $data['sebelumnya']);
        $this->assertSame('2026-10', $data['berikutnya']);
        $this->assertNull(app(PresensiBulanan::class)->untuk($this->hr, '2026-10')['berikutnya']);
    }

    public function test_tim_kosong_tidak_membagi_dengan_nol(): void
    {
        $picTanpaTim = Karyawan::factory()->pic()->create();

        $data = app(PresensiBulanan::class)->untuk($picTanpaTim, '2026-10');

        $this->assertSame(0, $data['jumlahTim']);
        $this->assertSame(0.0, $data['ringkas']['tingkat']);
        $this->assertSame(0, $data['ringkas']['hadir']);
    }

    public function test_bulan_tanpa_hari_kerja_berjalan_tidak_error(): void
    {
        Carbon::setTestNow('2026-11-01 09:00:00');

        $data = app(PresensiBulanan::class)->untuk($this->hr, '2026-11');

        $this->assertSame([], $data['harian']);
        $this->assertSame(0, $data['ringkas']['hariKerja']);
        $this->assertSame(0.0, $data['ringkas']['rataRata']);
    }

    public function test_dashboard_menampilkan_visualisasi_dan_mengikuti_parameter_bulan(): void
    {
        $this->siapkanData();
        $this->hadir($this->karyawan, '2026-09-15');

        $this->actingAs($this->hr)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Presensi per bulan')->assertSee('Oktober 2026')->assertSee('Kehadiran harian')
            ->assertSee('Tingkat kehadiran 6 bulan terakhir')->assertSee('Tepat waktu')->assertSee('Terlambat');

        $this->get(route('admin.dashboard', ['bulan' => '2026-09']))->assertOk()->assertSee('September 2026')->assertSee('22 hari kerja berjalan');
    }

    public function test_parameter_bulan_tidak_valid_atau_masa_depan_kembali_ke_bulan_ini(): void
    {
        foreach (['bukan-bulan', '2026-13', '2027-01', '', '2026-1'] as $bulan) {
            $this->actingAs($this->hr)->get(route('admin.dashboard', ['bulan' => $bulan]))->assertOk()->assertSee('Oktober 2026');
        }
    }

    public function test_dashboard_pic_membatasi_visualisasi_pada_timnya(): void
    {
        $this->siapkanData();

        $this->actingAs($this->pic)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('1 anggota tim aktif')->assertDontSee('5 karyawan aktif');
        $this->actingAs($this->hr)->get(route('admin.dashboard'))->assertOk()->assertSee('5 karyawan aktif');
    }

    public function test_karyawan_tidak_dapat_membuka_dashboard(): void
    {
        $this->actingAs($this->karyawan)->get(route('admin.dashboard', ['bulan' => '2026-10']))->assertForbidden();
    }
}
