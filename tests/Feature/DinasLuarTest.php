<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan as Status;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\PengajuanDinas;
use App\Models\QrDinas;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DinasLuarTest extends TestCase
{
    private function ajukan(Karyawan $pengaju, array $timpa = []): TestResponse
    {
        return $this->actingAs($pengaju)->post(route('admin.dinas.store'), $this->dataDinas($timpa));
    }

    private function putuskan(Karyawan $aktor, PengajuanDinas $dinas, string $aksi, ?string $catatan = 'Catatan uji.'): TestResponse
    {
        return $this->actingAs($aktor)->post(route('admin.dinas.putuskan', $dinas), ['aksi' => $aksi, 'catatan' => $catatan]);
    }

    public function test_pic_mengajukan_dinas_untuk_anggota_tim_dan_masuk_ke_hr(): void
    {
        $this->ajukan($this->pic)->assertRedirect()->assertSessionHasNoErrors();

        $dinas = PengajuanDinas::query()->sole();
        $this->assertSame('DNS-2610-0001', $dinas->no_pengajuan);
        $this->assertSame(Status::MenungguHr, $dinas->status);
        $this->assertSame($this->pic->getKey(), $dinas->id_pengaju);
        $this->assertSame($this->karyawan->getKey(), $dinas->id_karyawan);

        $riwayat = $dinas->riwayat()->sole();
        $this->assertSame(['pic', 'diajukan'], [$riwayat->tahap, $riwayat->keputusan->value]);
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->hr->getKey(), 'jenis' => 'pengajuan_masuk'])->count());
        $this->assertSame(0, QrDinas::query()->count(), 'QR tidak boleh terbit sebelum HR menyetujui.');
    }

    public function test_pic_tidak_dapat_mengajukan_untuk_bukan_anggota_timnya(): void
    {
        $this->ajukan($this->picLain)->assertForbidden();
        $this->ajukan($this->pic, ['id_karyawan' => $this->karyawanLain->getKey()])->assertForbidden();
        $this->ajukan($this->pic, ['id_karyawan' => $this->pic->getKey()])->assertForbidden();

        $this->assertSame(0, PengajuanDinas::query()->count());
    }

    public function test_karyawan_biasa_dan_hr_untuk_karyawan_biasa_ditolak(): void
    {
        $this->ajukan($this->karyawan)->assertForbidden();
        $this->ajukan($this->hr)->assertForbidden();

        $this->assertSame(0, PengajuanDinas::query()->count());
    }

    public function test_hr_mengajukan_untuk_pic_langsung_disetujui_tanpa_notifikasi_ke_dirinya(): void
    {
        $this->ajukan($this->hr, ['id_karyawan' => $this->pic->getKey()])->assertRedirect()->assertSessionHasNoErrors();

        $dinas = PengajuanDinas::query()->sole();
        $this->assertSame(Status::Disetujui, $dinas->status);
        $this->assertSame(['diajukan', 'disetujui'], $dinas->riwayat()->get()->map(fn ($r) => $r->keputusan->value)->all());
        $this->assertSame(['hr', 'hr'], $dinas->riwayat()->pluck('tahap')->all());

        $this->assertSame(0, Notifikasi::query()->where('id_penerima', $this->hr->getKey())->count());
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->pic->getKey(), 'jenis' => 'status_pengajuan'])->count());
    }

    public function test_pic_tidak_dapat_mengajukan_dinas_untuk_dirinya_sendiri(): void
    {
        $this->ajukan($this->pic, ['id_karyawan' => $this->pic->getKey()])->assertForbidden();
    }

    public function test_validasi_pengajuan(): void
    {
        $this->ajukan($this->pic, ['tujuan' => '', 'keperluan' => '', 'jenis_tujuan' => 'bulan'])->assertSessionHasErrors(['tujuan', 'keperluan', 'jenis_tujuan']);
        $this->ajukan($this->pic, ['tgl_mulai' => '2026-10-21', 'tgl_selesai' => '2026-10-23'])
            ->assertSessionHasErrors(['tgl_mulai' => 'Dinas luar harus diajukan sebelum berangkat: tanggal mulai tidak boleh sebelum hari ini.']);
        $this->ajukan($this->pic, ['tgl_mulai' => '2026-10-25', 'tgl_selesai' => '2026-10-24'])->assertSessionHasErrors('tgl_selesai');
        $this->ajukan($this->pic, ['id_karyawan' => 9999])->assertSessionHasErrors('id_karyawan');

        $this->assertSame(0, PengajuanDinas::query()->count());
    }

    public function test_dinas_yang_dimulai_hari_ini_diterima(): void
    {
        $this->ajukan($this->pic, ['tgl_mulai' => '2026-10-22', 'tgl_selesai' => '2026-10-22'])->assertSessionHasNoErrors();

        $this->assertSame(1, PengajuanDinas::query()->count());
    }

    public function test_periode_bertumpang_tindih_untuk_karyawan_yang_sama_ditolak(): void
    {
        $this->ajukan($this->pic)->assertSessionHasNoErrors();

        $this->ajukan($this->pic, ['tgl_mulai' => '2026-10-23', 'tgl_selesai' => '2026-10-26'])
            ->assertSessionHasErrors(['tgl_mulai' => 'Periode bertumpang tindih dengan dinas luar DNS-2610-0001 untuk karyawan ini.']);

        $this->ajukan($this->pic, ['tgl_mulai' => '2026-10-24', 'tgl_selesai' => '2026-10-26'])->assertSessionHasNoErrors();
        $this->assertSame(2, PengajuanDinas::query()->count());
    }

    public function test_dinas_ditolak_tidak_menghalangi_pengajuan_baru_pada_periode_yang_sama(): void
    {
        $this->ajukan($this->pic);
        $this->putuskan($this->hr, PengajuanDinas::query()->sole(), 'tolak', 'Belum perlu.');

        $this->ajukan($this->pic)->assertSessionHasNoErrors();

        $this->assertSame(2, PengajuanDinas::query()->count());
    }

    public function test_hr_menyetujui_dan_karyawan_serta_pengaju_diberi_tahu(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();

        $this->putuskan($this->hr, $dinas, 'setujui', null)->assertRedirect();

        $this->assertSame(Status::Disetujui, $dinas->fresh()->status);
        $this->assertSame(['pic', 'hr'], $dinas->riwayat()->pluck('tahap')->all());
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->pic->getKey(), 'jenis' => 'status_pengajuan'])->count());
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->karyawan->getKey(), 'jenis' => 'status_pengajuan'])->count());
    }

    public function test_tolak_tanpa_alasan_dan_kembalikan_tanpa_catatan_ditolak(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();

        $this->putuskan($this->hr, $dinas, 'tolak', '')->assertSessionHasErrors(['catatan' => 'Alasan wajib diisi.']);
        $this->putuskan($this->hr, $dinas, 'kembalikan', '  ')->assertSessionHasErrors(['catatan' => 'Catatan revisi wajib diisi.']);

        $this->assertSame(Status::MenungguHr, $dinas->fresh()->status);
    }

    public function test_pic_dan_pihak_lain_tidak_dapat_memutus(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();

        $this->putuskan($this->pic, $dinas, 'setujui')->assertForbidden();
        $this->putuskan($this->picLain, $dinas, 'setujui')->assertForbidden();
        $this->putuskan($this->karyawan, $dinas, 'setujui')->assertForbidden();

        $this->assertSame(Status::MenungguHr, $dinas->fresh()->status);
    }

    public function test_keputusan_akhir_tidak_dapat_diputus_ulang(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();
        $this->putuskan($this->hr, $dinas, 'setujui', null);

        $this->putuskan($this->hr, $dinas, 'tolak', 'Berubah pikiran.')->assertForbidden();
        $this->assertSame(Status::Disetujui, $dinas->fresh()->status);
    }

    public function test_dikembalikan_lalu_direvisi_dan_dikirim_ulang(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();
        $this->putuskan($this->hr, $dinas, 'kembalikan', 'Rinci keperluan.');

        $this->actingAs($this->pic)->get(route('admin.dinas.edit', $dinas))->assertOk()->assertSee('Rinci keperluan.', false);
        $this->actingAs($this->pic)->put(route('admin.dinas.update', $dinas), $this->dataDinas(['keperluan' => 'Kunjungan pelanggan, bawa sampel']))
            ->assertRedirect()->assertSessionHasNoErrors();

        $dinas->refresh();
        $this->assertSame(Status::MenungguHr, $dinas->status);
        $this->assertSame('Kunjungan pelanggan, bawa sampel', $dinas->keperluan);
        $this->assertSame('dikirim_ulang', $dinas->riwayat()->get()->last()->keputusan->value);
        $this->assertSame(1, PengajuanDinas::query()->count(), 'Revisi tidak boleh membuat pengajuan baru.');
    }

    public function test_hanya_pengaju_yang_dapat_merevisi_dan_hanya_saat_dikembalikan(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();

        // Masih menunggu HR: tidak dapat diubah siapa pun.
        $this->actingAs($this->pic)->put(route('admin.dinas.update', $dinas), $this->dataDinas())->assertForbidden();

        $this->putuskan($this->hr, $dinas, 'kembalikan', 'Revisi.');
        $this->actingAs($this->picLain)->put(route('admin.dinas.update', $dinas), $this->dataDinas())->assertForbidden();
        $this->actingAs($this->hr)->get(route('admin.dinas.edit', $dinas))->assertForbidden();
    }

    public function test_revisi_tidak_dapat_memindahkan_dinas_ke_karyawan_di_luar_wewenang(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();
        $this->putuskan($this->hr, $dinas, 'kembalikan', 'Revisi.');

        $this->actingAs($this->pic)->put(route('admin.dinas.update', $dinas), $this->dataDinas(['id_karyawan' => $this->karyawanLain->getKey()]))->assertForbidden();
        $this->assertSame($this->karyawan->getKey(), $dinas->fresh()->id_karyawan);
    }

    public function test_hak_lihat_pic_pengaju_dan_hr(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();

        $this->actingAs($this->pic)->get(route('admin.dinas.show', $dinas))->assertOk();
        $this->actingAs($this->hr)->get(route('admin.dinas.show', $dinas))->assertOk();
        $this->actingAs($this->picLain)->get(route('admin.dinas.show', $dinas))->assertForbidden();
        $this->actingAs($this->karyawan)->get(route('admin.dinas.show', $dinas))->assertForbidden();
    }

    public function test_daftar_pic_hanya_tim_sendiri_dan_hr_semua(): void
    {
        $milikTim = $this->dinasDisetujui();
        $milikLain = $this->dinasDisetujui(['id_karyawan' => $this->karyawanLain->getKey()], $this->picLain);

        $this->actingAs($this->pic)->get(route('admin.dinas.index'))->assertOk()
            ->assertSee(route('admin.dinas.show', $milikTim))->assertDontSee(route('admin.dinas.show', $milikLain));
        $this->actingAs($this->hr)->get(route('admin.dinas.index'))->assertOk()
            ->assertSee(route('admin.dinas.show', $milikTim))->assertSee(route('admin.dinas.show', $milikLain));
    }

    public function test_pilihan_karyawan_pada_formulir_mengikuti_wewenang(): void
    {
        $this->actingAs($this->pic)->get(route('admin.dinas.create'))->assertOk()
            ->assertSee($this->karyawan->nama)->assertDontSee($this->karyawanLain->nama);
        $this->actingAs($this->hr)->get(route('admin.dinas.create'))->assertOk()
            ->assertSee($this->pic->nama)->assertDontSee($this->karyawan->nama);
    }

    public function test_detail_menampilkan_tombol_sesuai_peran_dan_status(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();

        $this->actingAs($this->hr)->get(route('admin.dinas.show', $dinas))->assertOk()
            ->assertSee('Kembalikan untuk Revisi')->assertSee('Setujui')->assertDontSee('Terbitkan QR');
        $this->actingAs($this->pic)->get(route('admin.dinas.show', $dinas))->assertOk()
            ->assertDontSee('Kembalikan untuk Revisi')->assertDontSee('Terbitkan QR')->assertSee('harus diketahui dan disetujui HR lebih dulu');

        $this->putuskan($this->hr, $dinas, 'setujui', null);

        $this->actingAs($this->pic)->get(route('admin.dinas.show', $dinas))->assertOk()->assertSee('Terbitkan QR');
        $this->actingAs($this->hr)->get(route('admin.dinas.show', $dinas))->assertOk()->assertDontSee('Terbitkan QR');
    }

    public function test_membuka_detail_menandai_notifikasi_dibaca(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();
        $notif = Notifikasi::query()->where('id_penerima', $this->hr->getKey())->sole();

        $this->actingAs($this->hr)->get(route('admin.dinas.show', $dinas))->assertOk();

        $this->assertTrue($notif->fresh()->dibaca);
    }

    public function test_alur_utuh_dari_pengajuan_sampai_presensi_dinas(): void
    {
        $this->ajukan($this->pic);
        $dinas = PengajuanDinas::query()->sole();
        $this->putuskan($this->hr, $dinas, 'setujui', null);

        $this->actingAs($this->pic)->post(route('admin.qr.store'), ['id_dinas' => $dinas->getKey(), 'asal' => 'dinas'])
            ->assertRedirect(route('admin.dinas.show', $dinas));

        $this->actingAs($this->karyawan)->get(route('m.qr-dinas'))->assertOk()->assertSee('DL-2610-0001')->assertSee('<svg', false);
    }
}
