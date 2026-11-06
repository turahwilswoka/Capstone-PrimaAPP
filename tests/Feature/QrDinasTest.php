<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\QrDinas;
use App\Services\QrDinasService;
use Carbon\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class QrDinasTest extends TestCase
{
    private function dataQr(array $timpa = []): array
    {
        return [...[
            'id_karyawan' => $this->karyawan->getKey(),
            'jenis_tujuan' => 'luar_kota',
            'tujuan' => 'Surabaya',
            'keperluan' => 'Kunjungan pelanggan',
            'berlaku_mulai' => '2026-10-22',
            'berlaku_sampai' => '2026-10-23',
        ], ...$timpa];
    }

    /** @return array{qr: QrDinas, token: string} */
    private function buatQr(array $timpa = []): array
    {
        return app(QrDinasService::class)->buat($this->pic, $this->dataQr($timpa));
    }

    private function periksa(string $token): TestResponse
    {
        return $this->actingAs($this->karyawan)->postJson(route('m.qr.periksa'), ['token' => $token, 'jenis' => 'masuk']);
    }

    public function test_pic_atasan_langsung_dapat_membuat_qr(): void
    {
        $this->actingAs($this->pic)->post(route('admin.qr.store'), $this->dataQr())
            ->assertRedirect(route('admin.qr.index'))->assertSessionHas('qr_baru');

        $qr = QrDinas::query()->sole();
        $this->assertSame('DL-2610-0001', $qr->kode);
        $this->assertSame($this->pic->getKey(), $qr->id_pembuat);
    }

    public function test_pic_lain_tidak_dapat_membuat_qr_untuk_bukan_bawahannya(): void
    {
        $this->actingAs($this->picLain)->post(route('admin.qr.store'), $this->dataQr())->assertForbidden();

        $this->assertSame(0, QrDinas::query()->count());
    }

    public function test_karyawan_dan_hr_tidak_dapat_membuat_qr(): void
    {
        $this->actingAs($this->karyawan)->post(route('admin.qr.store'), $this->dataQr())->assertForbidden();
        $this->actingAs($this->hr)->post(route('admin.qr.store'), $this->dataQr())->assertForbidden();

        $this->assertSame(0, QrDinas::query()->count());
    }

    public function test_periode_tumpang_tindih_ditolak(): void
    {
        $this->buatQr();

        $this->actingAs($this->pic)->post(route('admin.qr.store'), $this->dataQr(['berlaku_mulai' => '2026-10-23', 'berlaku_sampai' => '2026-10-25']))
            ->assertSessionHasErrors('berlaku_mulai');

        $this->assertSame(1, QrDinas::query()->count());
    }

    public function test_periode_tidak_tumpang_tindih_diterima_dan_qr_dicabut_tidak_menghalangi(): void
    {
        $lama = $this->buatQr();
        $this->buatQr(['berlaku_mulai' => '2026-10-24', 'berlaku_sampai' => '2026-10-25']);
        app(QrDinasService::class)->cabut($lama['qr']);

        $this->buatQr();

        $this->assertSame(3, QrDinas::query()->count());
    }

    public function test_token_tidak_tersimpan_polos(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->buatQr();

        $this->assertSame(40, strlen($token));
        $this->assertSame(hash('sha256', $token), $qr->token_hash);
        $this->assertNotContains($token, QrDinas::query()->first()->getAttributes());
    }

    public function test_qr_valid_memberi_presensi_qr_dinas_tanpa_memeriksa_radius(): void
    {
        ['token' => $token] = $this->buatQr();

        $this->periksa($token)->assertOk()->assertJson(['valid' => true]);
        $this->get(route('m.qr.valid', ['jenis' => 'masuk']))->assertOk()->assertSee('QR dinas valid')->assertSee('Surabaya');

        $this->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'mode' => 'dinas', 'foto' => $this->foto()])
            ->assertOk()->assertJson(['ok' => true]);

        $presensi = Presensi::query()->sole();
        $this->assertSame('qr_dinas', $presensi->metode->value);
        $this->assertNull($presensi->jarak_m);
        $this->get(route('m.presensi.hasil', $presensi))->assertOk()->assertSee('Dinas Luar')->assertSee('QR dinas dan wajah');
    }

    public function test_presensi_dinas_tetap_wajib_verifikasi_wajah(): void
    {
        Pengaturan::atur('face_sim', 'gagal');
        ['token' => $token] = $this->buatQr();
        $this->periksa($token);

        $this->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'mode' => 'dinas', 'foto' => $this->foto()])
            ->assertOk()->assertJson(['ok' => false, 'kode' => 'wajah_gagal']);

        $this->assertSame(0, Presensi::query()->count());
    }

    public function test_presensi_mode_dinas_tanpa_memeriksa_qr_ditolak(): void
    {
        $this->actingAs($this->karyawan)->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'mode' => 'dinas', 'foto' => $this->foto()])
            ->assertOk()->assertJson(['ok' => false, 'kode' => 'qr_tidak_berlaku']);
    }

    public function test_qr_kedaluwarsa_ditolak(): void
    {
        ['token' => $token] = $this->buatQr();
        Carbon::setTestNow('2026-10-24 08:00:00');

        $this->periksa($token)->assertJson(['valid' => false, 'penyebab' => QrDinasService::LUAR_PERIODE]);
    }

    public function test_qr_belum_mulai_ditolak(): void
    {
        ['token' => $token] = $this->buatQr(['berlaku_mulai' => '2026-10-25', 'berlaku_sampai' => '2026-10-26']);

        $this->periksa($token)->assertJson(['valid' => false, 'penyebab' => QrDinasService::LUAR_PERIODE]);
    }

    public function test_batas_periode_bersifat_inklusif(): void
    {
        ['token' => $token] = $this->buatQr();
        Carbon::setTestNow('2026-10-23 23:50:00');

        $this->periksa($token)->assertJson(['valid' => true]);
    }

    public function test_qr_milik_karyawan_lain_ditolak(): void
    {
        ['token' => $token] = app(QrDinasService::class)->buat($this->picLain, $this->dataQr(['id_karyawan' => $this->karyawanLain->getKey()]));

        $this->periksa($token)->assertJson(['valid' => false, 'penyebab' => QrDinasService::MILIK_LAIN]);
    }

    public function test_qr_dicabut_ditolak(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->buatQr();

        $this->actingAs($this->pic)->post(route('admin.qr.cabut', $qr))->assertRedirect();

        $this->assertSame('dicabut', $qr->fresh()->status);
        $this->periksa($token)->assertJson(['valid' => false, 'penyebab' => QrDinasService::DICABUT]);
    }

    public function test_qr_dicabut_setelah_diperiksa_tidak_dapat_dipakai_presensi(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->buatQr();
        $this->periksa($token)->assertJson(['valid' => true]);
        app(QrDinasService::class)->cabut($qr);

        $this->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'mode' => 'dinas', 'foto' => $this->foto()])
            ->assertOk()->assertJson(['ok' => false, 'kode' => 'qr_tidak_berlaku']);
    }

    public function test_token_acak_ditolak(): void
    {
        $this->periksa('token-acak-yang-tidak-ada')->assertJson(['valid' => false, 'penyebab' => QrDinasService::TIDAK_DITEMUKAN]);
        $this->get(route('m.qr.tidak-valid', ['penyebab' => QrDinasService::TIDAK_DITEMUKAN]))
            ->assertOk()->assertSee('QR tidak dapat dipakai')->assertSee('Anda tidak dapat membuat QR sendiri.');
    }

    public function test_pic_lain_tidak_dapat_mencabut_atau_mengirim(): void
    {
        ['qr' => $qr] = $this->buatQr();

        $this->actingAs($this->picLain)->post(route('admin.qr.cabut', $qr))->assertForbidden();
        $this->actingAs($this->picLain)->postJson(route('admin.qr.kirim', $qr))->assertForbidden();
        $this->assertSame('aktif', $qr->fresh()->status);
    }

    public function test_kirim_ke_karyawan_membuat_notifikasi_tanpa_token(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->buatQr();

        $this->actingAs($this->pic)->postJson(route('admin.qr.kirim', $qr))->assertOk();

        $notifikasi = Notifikasi::query()->where('id_penerima', $this->karyawan->getKey())->sole();
        $this->assertStringContainsString('Surabaya', $notifikasi->isi);
        $this->assertStringNotContainsString($token, $notifikasi->isi.$notifikasi->tautan);
    }

    public function test_status_turunan_mengikuti_tanggal(): void
    {
        ['qr' => $qr] = $this->buatQr(['berlaku_mulai' => '2026-10-25', 'berlaku_sampai' => '2026-10-26']);
        $this->assertSame('Terjadwal', $qr->statusTurunan()->label());

        Carbon::setTestNow('2026-10-25 08:00:00');
        $this->assertSame('Aktif', $qr->statusTurunan()->label());

        Carbon::setTestNow('2026-10-27 08:00:00');
        $this->assertSame('Kedaluwarsa', $qr->statusTurunan()->label());
    }
}
