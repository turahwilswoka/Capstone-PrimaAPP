<?php

namespace Tests\Feature;

use App\Models\QrDinas;
use App\Services\QrDinasService;
use Carbon\Carbon;
use Tests\TestCase;

/** Halaman karyawan untuk mengunduh QR dinas luarnya, lalu mengunggahnya saat presensi. */
class QrDinasSayaTest extends TestCase
{
    /** @return array{qr: QrDinas, token: string} */
    private function terbitkan(array $timpa = []): array
    {
        return app(QrDinasService::class)->terbitkan($this->pic, $this->dinasDisetujui($timpa));
    }

    public function test_karyawan_melihat_qr_miliknya_dengan_gambar_dan_tombol_unduh(): void
    {
        ['qr' => $qr] = $this->terbitkan();

        $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk()
            ->assertSee($qr->kode)->assertSee('Surabaya (luar kota)')->assertSee('unduhQrPng', false)
            ->assertSee('<svg', false)->assertSee('Unggah QR untuk presensi')->assertSee('Aktif');
    }

    /** Regresi: tombol unduh pernah mengambil svg pertama di kartu (ikon lencana), bukan gambar QR. */
    public function test_tombol_unduh_menunjuk_wadah_gambar_qr_bukan_svg_pertama(): void
    {
        $this->terbitkan();

        $html = $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk()->getContent();

        $this->assertStringContainsString('data-qr-gambar', $html);
        $this->assertStringContainsString("querySelector('[data-qr-gambar] svg')", $html);
        $this->assertStringNotContainsString("querySelector('svg')", $html);
    }

    public function test_gambar_qr_memuat_token_yang_dapat_diperiksa_server(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->terbitkan();
        $svg = app(QrDinasService::class)->svgUntuk($qr);

        $this->assertSame($svg, app(QrDinasService::class)->svg($token));
        $this->actingAs($this->karyawan)->postJson(route('m.qr.periksa'), ['token' => $token, 'jenis' => 'masuk'])->assertJson(['valid' => true]);
    }

    public function test_karyawan_tidak_melihat_qr_milik_orang_lain(): void
    {
        $dinasLain = $this->dinasDisetujui(['id_karyawan' => $this->karyawanLain->getKey()], $this->picLain);
        ['qr' => $milikLain] = app(QrDinasService::class)->terbitkan($this->picLain, $dinasLain);

        $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk()
            ->assertDontSee($milikLain->kode)->assertSee('Belum ada QR dinas luar');
    }

    public function test_qr_dicabut_dan_kedaluwarsa_tidak_ditampilkan_sebagai_gambar(): void
    {
        ['qr' => $dicabut] = $this->terbitkan();
        app(QrDinasService::class)->cabut($dicabut);

        $respons = $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk();
        $respons->assertSee($dicabut->kode)->assertSee('Dicabut')->assertDontSee('unduhQrPng', false);
        $this->assertStringNotContainsString('aria-label="QR dinas', $respons->getContent());

        Carbon::setTestNow('2026-10-30 08:00:00');
        $this->get(route('m.qr-dinas'))->assertOk()->assertDontSee('unduhQrPng', false);
    }

    public function test_qr_terjadwal_dapat_diunduh_lebih_awal_tetapi_belum_untuk_presensi(): void
    {
        $this->terbitkan(['tgl_mulai' => '2026-10-27', 'tgl_selesai' => '2026-10-28']);

        $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk()
            ->assertSee('Terjadwal')->assertSee('unduhQrPng', false)->assertSee('QR berlaku mulai')->assertDontSee('Unggah QR untuk presensi');
    }

    public function test_qr_lama_tanpa_token_menampilkan_petunjuk_bukan_gambar(): void
    {
        QrDinas::create([
            'kode' => 'DL-2610-0098', 'id_karyawan' => $this->karyawan->getKey(), 'id_pembuat' => $this->pic->getKey(), 'jenis_tujuan' => 'luar_kota',
            'tujuan' => 'Bandung', 'keperluan' => 'Lama', 'berlaku_mulai' => '2026-10-22', 'berlaku_sampai' => '2026-10-23',
            'token_hash' => hash('sha256', 'lama'), 'status' => 'aktif',
        ]);

        $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk()
            ->assertSee('tidak dapat diunduh ulang')->assertDontSee('unduhQrPng', false);
    }

    public function test_pic_dan_hr_yang_berangkat_juga_punya_halaman_ini(): void
    {
        $dinas = $this->dinasDisetujui(['id_karyawan' => $this->pic->getKey()], $this->hr);
        app(QrDinasService::class)->terbitkan($this->hr, $dinas);

        $this->actingAs($this->pic)->get(route('m.qr-dinas'))->assertOk()->assertSee('DL-2610-0001')->assertSee('Unduh QR');
        $this->actingAs($this->hr)->get(route('m.qr-dinas'))->assertOk()->assertSee('Belum ada QR dinas luar');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('m.qr-dinas'))->assertRedirect(route('login'));
    }

    public function test_beranda_menunjukkan_qr_tersedia_hanya_bila_ada(): void
    {
        $this->actingAs($this->karyawan)->get(route('m.beranda'))->assertOk()->assertDontSee('QR dinas luar tersedia');

        $this->terbitkan();

        $this->get(route('m.beranda'))->assertOk()->assertSee('QR dinas luar tersedia');
    }

    public function test_halaman_presensi_dan_pindai_menawarkan_unggah_dan_qr_saya(): void
    {
        $this->actingAs($this->karyawan)->get(route('m.presensi.index'))->assertOk()
            ->assertSee('Dinas luar? Unggah atau pindai QR')->assertSee('QR Dinas Saya')
            ->assertSee('diterbitkan atasan setelah HR menyetujui');

        $this->get(route('m.qr.pindai'))->assertOk()
            ->assertSee('Unggah Gambar QR')->assertSee('type="file"', false)->assertSee('accept="image/*"', false);
    }

    public function test_pembacaan_berkas_memakai_elemen_terpisah_dari_kamera(): void
    {
        // Regresi: satu instance pemindai untuk kamera dan berkas membuat unggahan benar setelah gambar salah ikut gagal.
        $this->actingAs($this->karyawan)->get(route('m.qr.pindai'))->assertOk()
            ->assertSee('id="pembaca-qr"', false)->assertSee('id="pembaca-berkas"', false);
    }
}
