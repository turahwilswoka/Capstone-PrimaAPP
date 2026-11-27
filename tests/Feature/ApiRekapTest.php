<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\Rekap;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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

    /** Membuka berkas Excel hasil ekspor, dengan grafik ikut terbaca. */
    private function bukaExcel(TestResponse $respons): Spreadsheet
    {
        $respons->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', $respons->headers->get('Content-Disposition'));

        $berkas = tempnam(sys_get_temp_dir(), 'rekap').'.xlsx';
        file_put_contents($berkas, $respons->streamedContent());
        $pembaca = IOFactory::createReader('Xlsx');
        $pembaca->setIncludeCharts(true);
        $buku = $pembaca->load($berkas);
        unlink($berkas);

        return $buku;
    }

    /** @return array<int, array<int, mixed>> Baris tabel sheet "Rekap Karyawan" (rumus sudah dihitung) menurut NIK. */
    private function barisPerNik(Spreadsheet $buku): array
    {
        $ws = $buku->getSheetByName('Rekap Karyawan');
        $hasil = [];
        foreach ($ws->rangeToArray('A6:L'.$ws->getHighestRow(), null, true, false) as $baris) {
            if (is_string($baris[1]) && str_starts_with($baris[1], 'EMP-')) {
                $hasil[$baris[1]] = $baris;
            }
        }

        return $hasil;
    }

    public function test_halaman_dan_excel_rekap_cocok_dengan_api(): void
    {
        $this->siapkanData();

        $this->actingAs($this->hr)->get(route('admin.rekap', ['bulan' => '2026-10']))->assertOk()->assertSee($this->karyawan->nama)->assertSee('Ekspor Excel');

        $buku = $this->bukaExcel($this->get(route('admin.rekap.ekspor', ['bulan' => '2026-10'])));
        $baris = $this->barisPerNik($buku)[$this->karyawan->nik];

        // No, NIK, Nama, Departemen, Hadir, Terlambat, Tepat Waktu, % Kehadiran, Jam Lembur, Izin, Sakit, Cuti.
        $this->assertSame([$this->karyawan->nik, $this->karyawan->nama, 'Produksi'], array_slice($baris, 1, 3));
        $this->assertEquals([1, 0, 1], array_slice($baris, 4, 3));
        $this->assertEquals([3, 0, 2, 0], array_slice($baris, 8, 4));
        $this->assertGreaterThan(0, $baris[7]);
        $this->assertLessThanOrEqual(1, $baris[7]);
        $this->assertSame(1, Presensi::query()->count());
    }

    public function test_excel_punya_tiga_sheet_total_rumus_dan_grafik(): void
    {
        $this->siapkanData();

        $buku = $this->bukaExcel($this->actingAs($this->hr)->get(route('admin.rekap.ekspor', ['bulan' => '2026-10'])));

        $this->assertSame(['Ringkasan', 'Rekap Karyawan', 'Analisis'], $buku->getSheetNames());
        $this->assertSame('Ringkasan', $buku->getActiveSheet()->getTitle());

        $ringkasan = $buku->getSheetByName('Ringkasan');
        $this->assertStringContainsString('Oktober 2026', $ringkasan->getCell('B3')->getValue());
        $this->assertGreaterThanOrEqual(3, count($ringkasan->getChartCollection()));
        // Kartu indikator: jumlah karyawan, kehadiran, keterlambatan, jam lembur, izin+sakit+cuti.
        $this->assertSame(Karyawan::query()->aktif()->count(), (int) $ringkasan->getCell('B7')->getCalculatedValue());
        $this->assertSame(1, (int) $ringkasan->getCell('D7')->getCalculatedValue());
        $this->assertSame(0, (int) $ringkasan->getCell('F7')->getCalculatedValue());
        $this->assertEquals(3, $ringkasan->getCell('J7')->getCalculatedValue());
        $this->assertSame(2, (int) $ringkasan->getCell('L7')->getCalculatedValue());

        $rekap = $buku->getSheetByName('Rekap Karyawan');
        $total = 6 + Karyawan::query()->aktif()->count();
        $this->assertSame('Total', $rekap->getCell("A{$total}")->getValue());
        $this->assertSame('=SUM(E6:E'.($total - 1).')', $rekap->getCell("E{$total}")->getValue());
        $this->assertEquals(1, $rekap->getCell("E{$total}")->getCalculatedValue());
        $this->assertSame('A5:L'.($total - 1), $rekap->getAutoFilter()->getRange());
        $this->assertSame('D6', $rekap->getFreezePane());

        // Total per departemen pada sheet Analisis sama dengan total pada tabel karyawan.
        $analisis = $buku->getSheetByName('Analisis');
        $baris = collect(range(6, 12))->first(fn (int $r) => $analisis->getCell("A{$r}")->getValue() === 'Produksi');
        $this->assertNotNull($baris);
        $this->assertEquals(1, $analisis->getCell("C{$baris}")->getCalculatedValue());
        $this->assertEquals(3, $analisis->getCell("G{$baris}")->getCalculatedValue());
    }

    public function test_isi_sel_yang_diawali_tanda_sama_dengan_tidak_menjadi_rumus(): void
    {
        $this->karyawan->update(['nama' => '=HYPERLINK("http://x.test","klik")']);

        $buku = $this->bukaExcel($this->actingAs($this->hr)->get(route('admin.rekap.ekspor', ['bulan' => '2026-10'])));
        $ws = $buku->getSheetByName('Rekap Karyawan');
        $ditemukan = 0;
        for ($r = 6; $r < 6 + Karyawan::query()->aktif()->count(); $r++) {
            $sel = $ws->getCell("C{$r}");
            if (str_starts_with((string) $sel->getValue(), '=HYPERLINK')) {
                $ditemukan++;
                $this->assertSame('=HYPERLINK("http://x.test","klik")', $sel->getValue());
                $this->assertSame('s', $sel->getDataType());
            }
        }
        $this->assertSame(1, $ditemukan);
    }

    public function test_excel_bulan_tanpa_data_tetap_terbentuk_tanpa_grafik_kosong(): void
    {
        $buku = $this->bukaExcel($this->actingAs($this->hr)->get(route('admin.rekap.ekspor', ['bulan' => '2031-01'])));

        $this->assertSame(0, count($buku->getSheetByName('Ringkasan')->getChartCollection()));
        $this->assertStringContainsString('Belum ada presensi', $buku->getSheetByName('Ringkasan')->getCell('B11')->getValue());
        $this->assertSame(0, (int) $buku->getSheetByName('Rekap Karyawan')->getCell('D3')->getValue());
    }

    public function test_bulan_tidak_valid_pada_ekspor_memakai_bulan_berjalan(): void
    {
        $respons = $this->actingAs($this->hr)->get(route('admin.rekap.ekspor', ['bulan' => '2026-13']))->assertOk();

        $this->assertStringContainsString('rekap-'.now()->format('Y-m').'.xlsx', $respons->headers->get('Content-Disposition'));
    }

    public function test_pic_hanya_melihat_rekap_tim_sendiri(): void
    {
        $this->actingAs($this->pic)->get(route('admin.rekap', ['bulan' => '2026-10']))->assertOk()
            ->assertSee($this->karyawan->nama)->assertDontSee($this->karyawanLain->nama);

        $buku = $this->bukaExcel($this->get(route('admin.rekap.ekspor', ['bulan' => '2026-10'])));
        $nik = array_keys($this->barisPerNik($buku));

        $this->assertContains($this->karyawan->nik, $nik);
        $this->assertNotContains($this->karyawanLain->nik, $nik);
        $this->assertStringContainsString('Tim '.$this->pic->nama, $buku->getSheetByName('Ringkasan')->getCell('B4')->getValue());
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
