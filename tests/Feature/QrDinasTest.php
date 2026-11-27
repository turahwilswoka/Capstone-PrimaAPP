<?php

namespace Tests\Feature;

use App\Exceptions\TransisiTidakSah;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\QrDinas;
use App\Services\DinasService;
use App\Services\QrDinasService;
use Carbon\Carbon;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QrDinasTest extends TestCase
{
    /** @return array{qr: QrDinas, token: string} */
    private function buatQr(array $timpa = []): array
    {
        return app(QrDinasService::class)->terbitkan($this->pic, $this->dinasDisetujui($timpa));
    }

    private function periksa(string $token): TestResponse
    {
        return $this->actingAs($this->karyawan)->postJson(route('m.qr.periksa'), ['token' => $token, 'jenis' => 'masuk']);
    }

    public function test_pic_atasan_langsung_dapat_menerbitkan_qr_dari_dinas_yang_disetujui(): void
    {
        $dinas = $this->dinasDisetujui();

        $this->actingAs($this->pic)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey(), 'asal' => 'qr'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $qr = QrDinas::query()->sole();
        $this->assertSame('DL-2610-0001', $qr->kode);
        $this->assertSame($this->pic->getKey(), $qr->id_pembuat);
        $this->assertSame($dinas->getKey(), $qr->id_dinas);
        $this->assertSame('Surabaya', $qr->tujuan);
        $this->assertSame('2026-10-22', $qr->berlaku_mulai->toDateString());
        $this->assertSame('2026-10-23', $qr->berlaku_sampai->toDateString());
    }

    public function test_qr_tidak_dapat_diterbitkan_dari_dinas_yang_belum_disetujui(): void
    {
        $menunggu = app(DinasService::class)->ajukan($this->pic, $this->dataDinas());

        $this->actingAs($this->pic)->post(route('admin.qr.store'), ['id_dinas' => $menunggu->getKey()])->assertForbidden();
        $this->assertSame(0, QrDinas::query()->count());
    }

    public function test_pic_lain_tidak_dapat_menerbitkan_qr_untuk_bukan_bawahannya(): void
    {
        $dinas = $this->dinasDisetujui();

        $this->actingAs($this->picLain)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey()])->assertForbidden();
        $this->assertSame(0, QrDinas::query()->count());
    }

    public function test_karyawan_dan_hr_tidak_dapat_menerbitkan_qr_untuk_karyawan(): void
    {
        $dinas = $this->dinasDisetujui();

        $this->actingAs($this->karyawan)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey()])->assertForbidden();
        // HR berwenang atas dinas PIC, bukan atas dinas karyawan biasa.
        $this->actingAs($this->hr)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey()])->assertForbidden();

        $this->assertSame(0, QrDinas::query()->count());
    }

    public function test_hr_menerbitkan_qr_untuk_pic_dan_pic_tidak_dapat_untuk_dirinya_sendiri(): void
    {
        $dinas = $this->dinasDisetujui(['id_karyawan' => $this->pic->getKey()], $this->hr);

        $this->actingAs($this->pic)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey()])->assertForbidden();
        $this->actingAs($this->hr)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey()])->assertRedirect();

        $qr = QrDinas::query()->sole();
        $this->assertSame($this->hr->getKey(), $qr->id_pembuat);
        $this->assertSame($this->pic->getKey(), $qr->id_karyawan);
    }

    public function test_dinas_yang_periodenya_sudah_berakhir_tidak_dapat_diberi_qr(): void
    {
        $dinas = $this->dinasDisetujui();
        Carbon::setTestNow('2026-10-24 08:00:00');

        $this->expectException(ValidationException::class);

        app(QrDinasService::class)->terbitkan($this->pic, $dinas);
    }

    public function test_layanan_menolak_penerbit_yang_tidak_berwenang_walau_tanpa_policy(): void
    {
        $dinas = $this->dinasDisetujui();

        $this->expectException(TransisiTidakSah::class);

        app(QrDinasService::class)->terbitkan($this->picLain, $dinas);
    }

    public function test_qr_kedua_untuk_dinas_yang_sama_ditolak_selama_masih_aktif(): void
    {
        $layanan = app(QrDinasService::class);
        ['qr' => $pertama] = $layanan->terbitkan($this->pic, $dinas = $this->dinasDisetujui());

        try {
            $layanan->terbitkan($this->pic, $dinas);
            $this->fail('QR kedua seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($pertama->kode, $e->errors()['id_dinas'][0]);
        }

        $layanan->cabut($pertama);
        $layanan->terbitkan($this->pic, $dinas);

        $this->assertSame(2, QrDinas::query()->count());
    }

    public function test_qr_lama_tanpa_dinas_yang_tumpang_tindih_menolak_penerbitan_baru(): void
    {
        QrDinas::create([
            'kode' => 'DL-2610-0099', 'id_karyawan' => $this->karyawan->getKey(), 'id_pembuat' => $this->pic->getKey(), 'jenis_tujuan' => 'luar_kota',
            'tujuan' => 'Bandung', 'keperluan' => 'Lama', 'berlaku_mulai' => '2026-10-23', 'berlaku_sampai' => '2026-10-25',
            'token_hash' => hash('sha256', 'lama'), 'status' => 'aktif',
        ]);

        $this->expectException(ValidationException::class);

        app(QrDinasService::class)->terbitkan($this->pic, $this->dinasDisetujui());
    }

    public function test_token_tersimpan_terenkripsi_dan_hash_tidak_polos(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->buatQr();
        $layanan = app(QrDinasService::class);

        $this->assertSame(40, strlen($token));
        $this->assertSame(hash('sha256', $token), $qr->token_hash);
        $this->assertNotSame($token, $qr->token_terenkripsi);
        $this->assertNotContains($token, QrDinas::query()->first()->getAttributes());
        $this->assertSame($token, $layanan->tokenUntuk($qr));
        $this->assertStringContainsString('<svg', $layanan->svgUntuk($qr));
        $this->assertArrayNotHasKey('token_terenkripsi', $qr->toArray());
    }

    public function test_qr_lama_tanpa_token_tersimpan_tidak_dapat_ditampilkan_ulang(): void
    {
        $qr = QrDinas::create([
            'kode' => 'DL-2610-0098', 'id_karyawan' => $this->karyawan->getKey(), 'id_pembuat' => $this->pic->getKey(), 'jenis_tujuan' => 'luar_kota',
            'tujuan' => 'Bandung', 'keperluan' => 'Lama', 'berlaku_mulai' => '2026-10-22', 'berlaku_sampai' => '2026-10-23',
            'token_hash' => hash('sha256', 'lama'), 'status' => 'aktif',
        ]);

        $this->assertNull(app(QrDinasService::class)->svgUntuk($qr));
        $this->assertFalse($qr->dapatDiunduh());
    }

    public function test_penerbitan_memberi_tahu_karyawan_tanpa_membocorkan_token(): void
    {
        ['token' => $token] = $this->buatQr();

        $notifikasi = Notifikasi::query()->where(['id_penerima' => $this->karyawan->getKey(), 'jenis' => 'qr_dinas'])->sole();

        $this->assertStringContainsString('Surabaya', $notifikasi->isi);
        $this->assertStringContainsString('QR Dinas Saya', $notifikasi->isi);
        $this->assertSame(route('m.qr-dinas', [], false), $notifikasi->tautan);
        $this->assertStringNotContainsString($token, $notifikasi->isi.$notifikasi->tautan);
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
        ['token' => $token] = $this->buatQr(['tgl_mulai' => '2026-10-25', 'tgl_selesai' => '2026-10-26']);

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
        $dinas = $this->dinasDisetujui(['id_karyawan' => $this->karyawanLain->getKey()], $this->picLain);
        ['token' => $token] = app(QrDinasService::class)->terbitkan($this->picLain, $dinas);

        $this->periksa($token)->assertJson(['valid' => false, 'penyebab' => QrDinasService::MILIK_LAIN]);
    }

    public function test_qr_dicabut_ditolak_dan_karyawan_diberi_tahu(): void
    {
        ['qr' => $qr, 'token' => $token] = $this->buatQr();

        $this->actingAs($this->pic)->post(route('admin.qr.cabut', $qr))->assertRedirect();

        $this->assertSame('dicabut', $qr->fresh()->status);
        $this->periksa($token)->assertJson(['valid' => false, 'penyebab' => QrDinasService::DICABUT]);
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->karyawan->getKey(), 'judul' => 'QR dinas luar dicabut'])->count());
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

    public function test_pic_lain_tidak_dapat_mencabut_atau_mengirim_tetapi_hr_dapat_mencabut(): void
    {
        ['qr' => $qr] = $this->buatQr();

        $this->actingAs($this->picLain)->post(route('admin.qr.cabut', $qr))->assertForbidden();
        $this->actingAs($this->picLain)->postJson(route('admin.qr.kirim', $qr))->assertForbidden();
        $this->assertSame('aktif', $qr->fresh()->status);

        $this->actingAs($this->hr)->post(route('admin.qr.cabut', $qr))->assertRedirect();
        $this->assertSame('dicabut', $qr->fresh()->status);
    }

    public function test_kirim_ulang_pemberitahuan_ke_karyawan(): void
    {
        ['qr' => $qr] = $this->buatQr();

        $this->actingAs($this->pic)->postJson(route('admin.qr.kirim', $qr))->assertOk();

        $this->assertSame(2, Notifikasi::query()->where(['id_penerima' => $this->karyawan->getKey(), 'jenis' => 'qr_dinas'])->count());
    }

    public function test_pic_hanya_melihat_qr_miliknya_dan_hr_melihat_semua(): void
    {
        ['qr' => $milikPic] = $this->buatQr();
        $dinasLain = $this->dinasDisetujui(['id_karyawan' => $this->karyawanLain->getKey()], $this->picLain);
        ['qr' => $milikLain] = app(QrDinasService::class)->terbitkan($this->picLain, $dinasLain);

        $this->actingAs($this->pic)->get(route('admin.qr.index'))->assertOk()->assertSee($milikPic->kode)->assertDontSee($milikLain->kode);
        $this->actingAs($this->pic)->get(route('admin.qr.index', ['qr' => $milikLain->getKey()]))->assertForbidden();
        $this->actingAs($this->hr)->get(route('admin.qr.index'))->assertOk()->assertSee($milikPic->kode)->assertSee($milikLain->kode);
        $this->get(route('admin.qr.index', ['qr' => $milikLain->getKey()]))->assertOk()->assertSee('id="gambar-qr"', false);
    }

    public function test_status_turunan_mengikuti_tanggal(): void
    {
        ['qr' => $qr] = $this->buatQr(['tgl_mulai' => '2026-10-25', 'tgl_selesai' => '2026-10-26']);
        $this->assertSame('Terjadwal', $qr->statusTurunan()->label());

        Carbon::setTestNow('2026-10-25 08:00:00');
        $this->assertSame('Aktif', $qr->statusTurunan()->label());

        Carbon::setTestNow('2026-10-27 08:00:00');
        $this->assertSame('Kedaluwarsa', $qr->statusTurunan()->label());
    }
}
