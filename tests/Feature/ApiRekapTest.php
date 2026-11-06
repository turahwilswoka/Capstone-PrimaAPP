<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\Rekap;
use Tests\TestCase;

class ApiRekapTest extends TestCase
{
    private const KUNCI = 'kunci-uji-payroll';

    protected function setUp(): void
    {
        parent::setUp();
        config(['presensi.payroll_api_key' => self::KUNCI]);
    }

    private function siapkanData(): void
    {
        $this->actingAs($this->karyawan)->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'lat' => -6.2, 'lng' => 106.8, 'foto' => $this->foto()])->assertOk();

        $lembur = $this->lemburTerkirim();
        $this->actingAs($this->pic)->post(route('admin.lembur.putuskan', $lembur), ['aksi' => 'setujui']);
        $this->actingAs($this->hr)->post(route('admin.lembur.putuskan', $lembur), ['aksi' => 'setujui']);

        $izin = $this->izinTerkirim();
        $this->actingAs($this->pic)->post(route('admin.izin.putuskan', $izin), ['aksi' => 'setujui']);
        $this->actingAs($this->hr)->post(route('admin.izin.putuskan', $izin), ['aksi' => 'setujui']);

        // Pengajuan yang belum disetujui tidak boleh ikut terhitung.
        $this->lemburTerkirim();

        auth()->logout();
        $this->flushHeaders();
    }

    public function test_tanpa_kunci_401(): void
    {
        $this->getJson('/api/v1/rekap?bulan=2026-10')->assertUnauthorized();
    }

    public function test_kunci_salah_401(): void
    {
        $this->withHeader('X-API-Key', 'salah')->getJson('/api/v1/rekap?bulan=2026-10')->assertUnauthorized();
    }

    public function test_kunci_kosong_di_server_selalu_401(): void
    {
        config(['presensi.payroll_api_key' => '']);

        $this->withHeader('X-API-Key', '')->getJson('/api/v1/rekap?bulan=2026-10')->assertUnauthorized();
    }

    public function test_bulan_tidak_valid_422(): void
    {
        $this->withHeader('X-API-Key', self::KUNCI)->getJson('/api/v1/rekap?bulan=oktober')->assertStatus(422);
    }

    public function test_kunci_benar_menghasilkan_json_yang_cocok_dengan_rekap(): void
    {
        $this->siapkanData();

        $respons = $this->withHeader('X-API-Key', self::KUNCI)->getJson('/api/v1/rekap?bulan=2026-10')->assertOk();

        $respons->assertJsonPath('bulan', '2026-10');
        $this->assertEquals(app(Rekap::class)->bulan('2026-10')->toArray(), $respons->json('data'));

        $baris = collect($respons->json('data'))->firstWhere('nik', $this->karyawan->nik);
        $this->assertSame(1, $baris['hari_hadir']);
        $this->assertSame(0, $baris['hari_terlambat']);
        $this->assertEquals(3, $baris['jam_lembur']);
        $this->assertSame(2, $baris['hari_sakit']);
        $this->assertSame(0, $baris['hari_izin']);
        $this->assertSame(0, $baris['hari_cuti']);
    }

    public function test_halaman_dan_csv_rekap_cocok_dengan_api(): void
    {
        $this->siapkanData();

        $this->actingAs($this->hr)->get(route('admin.rekap', ['bulan' => '2026-10']))->assertOk()->assertSee($this->karyawan->nama);

        $csv = $this->get(route('admin.rekap.ekspor', ['bulan' => '2026-10']))->assertOk()->streamedContent();
        $baris = collect(explode("\n", $csv))->map(fn ($b) => str_getcsv($b, ',', '"', ''))->firstWhere(0, $this->karyawan->nik);

        $this->assertSame([$this->karyawan->nik, $this->karyawan->nama, 'Produksi', '1', '0', '3', '0', '2', '0'], $baris);
        $this->assertSame(1, Presensi::query()->count());
    }

    public function test_pic_hanya_melihat_rekap_tim_sendiri(): void
    {
        $this->actingAs($this->pic)->get(route('admin.rekap', ['bulan' => '2026-10']))->assertOk()
            ->assertSee($this->karyawan->nama)->assertDontSee($this->karyawanLain->nama);

        $csv = $this->get(route('admin.rekap.ekspor', ['bulan' => '2026-10']))->assertOk()->streamedContent();

        $this->assertStringContainsString($this->karyawan->nik, $csv);
        $this->assertStringNotContainsString($this->karyawanLain->nik, $csv);
    }

    public function test_izin_lintas_bulan_hanya_dihitung_bagiannya(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['tgl_mulai' => '2026-10-30', 'tgl_selesai' => '2026-11-02']));
        $izin = PengajuanIzin::query()->sole();
        $this->actingAs($this->pic)->post(route('admin.izin.putuskan', $izin), ['aksi' => 'setujui']);
        $this->actingAs($this->hr)->post(route('admin.izin.putuskan', $izin), ['aksi' => 'setujui']);

        $oktober = app(Rekap::class)->bulan('2026-10')->firstWhere('nik', $this->karyawan->nik);
        $november = app(Rekap::class)->bulan('2026-11')->firstWhere('nik', $this->karyawan->nik);

        $this->assertSame(2, $oktober['hari_sakit']);
        $this->assertSame(2, $november['hari_sakit']);
    }
}
