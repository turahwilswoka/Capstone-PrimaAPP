<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\PengajuanLembur;
use App\Models\Presensi;
use App\Models\RiwayatPersetujuan;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class AksesTest extends TestCase
{
    private function presensiMilik(): Presensi
    {
        $this->actingAs($this->karyawan)->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'lat' => -6.2, 'lng' => 106.8, 'foto' => $this->foto()])->assertOk();

        return Presensi::query()->sole();
    }

    public function test_karyawan_tidak_dapat_membuka_pengajuan_milik_orang_lain(): void
    {
        $lembur = $this->lemburTerkirim();
        $izin = $this->izinTerkirim();

        $this->actingAs($this->karyawanLain);
        $this->get(route('m.lembur.show', $lembur))->assertForbidden();
        $this->get(route('m.lembur.edit', $lembur))->assertForbidden();
        $this->get(route('m.izin.show', $izin))->assertForbidden();
        $this->get(route('m.izin.edit', $izin))->assertForbidden();
    }

    public function test_karyawan_tidak_dapat_membuka_berkas_atau_spl_milik_orang_lain(): void
    {
        $lembur = $this->lemburTerkirim();
        $izin = $this->izinTerkirim();
        $bukti = $izin->bukti()->first();
        $presensi = $this->presensiMilik();

        $this->actingAs($this->karyawanLain);
        $this->get(route('spl.show', $lembur))->assertForbidden();
        $this->get(route('spl.pdf', $lembur))->assertForbidden();
        $this->get(route('berkas.bukti', $bukti))->assertForbidden();
        $this->get(route('berkas.foto', $presensi))->assertForbidden();
    }

    public function test_pemilik_dapat_membuka_miliknya(): void
    {
        $izin = $this->izinTerkirim();
        $lembur = $this->lemburTerkirim();
        $presensi = $this->presensiMilik();

        $this->actingAs($this->karyawan);
        $this->get(route('m.lembur.show', $lembur))->assertOk();
        $this->get(route('m.izin.show', $izin))->assertOk();
        $this->get(route('spl.show', $lembur))->assertOk();
        $this->get(route('berkas.bukti', $izin->bukti()->first()))->assertOk();
        $this->get(route('berkas.foto', $presensi))->assertOk();
    }

    public function test_pic_hanya_tim_sendiri(): void
    {
        $lembur = $this->lemburTerkirim();
        $izin = $this->izinTerkirim();
        $presensi = $this->presensiMilik();

        $this->actingAs($this->pic);
        $this->get(route('admin.lembur.show', $lembur))->assertOk();
        $this->get(route('admin.izin.show', $izin))->assertOk();
        $this->get(route('spl.show', $lembur))->assertOk();
        $this->get(route('berkas.bukti', $izin->bukti()->first()))->assertOk();
        $this->get(route('berkas.foto', $presensi))->assertOk();

        $this->actingAs($this->picLain);
        $this->get(route('admin.lembur.show', $lembur))->assertForbidden();
        $this->get(route('admin.izin.show', $izin))->assertForbidden();
        $this->get(route('spl.show', $lembur))->assertForbidden();
        $this->get(route('berkas.bukti', $izin->bukti()->first()))->assertForbidden();
        $this->get(route('berkas.foto', $presensi))->assertForbidden();
    }

    public function test_daftar_pic_hanya_menampilkan_tim_dan_hr_semua(): void
    {
        $milikTim = $this->lemburTerkirim();
        $milikLain = $this->lemburTerkirim($this->karyawanLain);

        $this->actingAs($this->pic)->get(route('admin.lembur.index'))->assertOk()
            ->assertSee($milikTim->no_pengajuan)->assertDontSee($milikLain->no_pengajuan);

        $this->actingAs($this->hr)->get(route('admin.lembur.index'))->assertOk()
            ->assertSee($milikTim->no_pengajuan)->assertSee($milikLain->no_pengajuan);
    }

    public function test_hr_dapat_melihat_semua(): void
    {
        $lembur = $this->lemburTerkirim();
        $izin = $this->izinTerkirim($this->karyawanLain);
        $presensi = $this->presensiMilik();

        $this->actingAs($this->hr);
        $this->get(route('admin.lembur.show', $lembur))->assertOk();
        $this->get(route('admin.izin.show', $izin))->assertOk();
        $this->get(route('spl.pdf', $lembur))->assertOk();
        $this->get(route('berkas.bukti', $izin->bukti()->first()))->assertOk();
        $this->get(route('berkas.foto', $presensi))->assertOk();
    }

    public function test_berkas_tidak_tersedia_lewat_url_publik(): void
    {
        $bukti = $this->izinTerkirim()->bukti()->first();

        $this->assertFileDoesNotExist(public_path($bukti->path_berkas));
        $this->assertFileDoesNotExist(public_path('storage/'.$bukti->path_berkas));
        Storage::disk('local')->assertExists($bukti->path_berkas);

        auth()->logout();
        $this->get(route('berkas.bukti', $bukti))->assertRedirect(route('login'));
    }

    public function test_riwayat_tidak_dapat_diubah(): void
    {
        $riwayat = $this->lemburTerkirim()->riwayat()->first();

        $this->expectException(LogicException::class);
        $riwayat->update(['catatan' => 'diubah']);
    }

    public function test_riwayat_tidak_dapat_dihapus(): void
    {
        $riwayat = $this->lemburTerkirim()->riwayat()->first();

        try {
            $riwayat->delete();
            $this->fail('Riwayat seharusnya tidak dapat dihapus.');
        } catch (LogicException) {
            $this->assertNotNull(RiwayatPersetujuan::find($riwayat->getKey()));
        }
    }

    public function test_peran_tidak_dapat_membuka_halaman_peran_lain(): void
    {
        $this->actingAs($this->karyawan);
        foreach (['admin.dashboard', 'admin.lembur.index', 'admin.izin.index', 'admin.presensi', 'admin.qr.index', 'admin.tim', 'admin.karyawan.index', 'admin.rekap', 'admin.pengaturan'] as $rute) {
            $this->get(route($rute))->assertForbidden();
        }

        $this->actingAs($this->pic);
        foreach (['admin.karyawan.index', 'admin.pengaturan', 'm.lembur.index', 'm.izin.index', 'm.lembur.create'] as $rute) {
            $this->get(route($rute))->assertForbidden();
        }

        $this->actingAs($this->hr);
        foreach (['admin.tim', 'm.lembur.create', 'm.izin.create'] as $rute) {
            $this->get(route($rute))->assertForbidden();
        }
    }

    public function test_peran_tidak_berhak_mendapat_403_untuk_id_yang_ada_maupun_tidak_ada(): void
    {
        $lembur = $this->lemburTerkirim();

        // Karyawan pada halaman admin dan PIC pada halaman karyawan: ID ada atau tidak, jawabannya sama (bukan 404).
        $this->actingAs($this->karyawan);
        $this->get('/admin/lembur/'.$lembur->getKey())->assertForbidden();
        $this->get('/admin/lembur/99999')->assertForbidden();
        $this->get('/admin/dinas/99999')->assertForbidden();

        $this->actingAs($this->pic);
        $this->get('/m/pengajuan/lembur/'.$lembur->getKey())->assertForbidden();
        $this->get('/m/pengajuan/lembur/99999')->assertForbidden();

        // Peran yang berhak tetap mendapat 404 untuk ID yang memang tidak ada.
        $this->actingAs($this->hr)->get('/admin/lembur/99999')->assertNotFound();
    }

    public function test_pic_dan_hr_tidak_dapat_mengajukan_tetapi_dapat_presensi(): void
    {
        foreach ([$this->pic, $this->hr] as $pengguna) {
            $this->actingAs($pengguna);
            $this->post(route('m.lembur.store'), $this->dataLembur())->assertForbidden();
            $this->post(route('m.lembur.dadakan.store'), $this->dataDadakan())->assertForbidden();
            $this->post(route('m.izin.store'), $this->dataIzin())->assertForbidden();
            $this->get(route('m.presensi.index'))->assertOk();
            $this->withHeader('Accept', 'application/json')
                ->post(route('m.presensi.kirim'), ['jenis' => 'masuk', 'lat' => -6.2, 'lng' => 106.8, 'foto' => $this->foto()])
                ->assertOk();
        }

        $this->assertSame(0, PengajuanLembur::query()->count());
    }

    public function test_pemilik_hanya_mengubah_draf_atau_dikembalikan(): void
    {
        $lembur = $this->lemburTerkirim();

        $this->actingAs($this->karyawan)->put(route('m.lembur.update', $lembur), $this->dataLembur())->assertForbidden();
    }

    public function test_notifikasi_orang_lain_tidak_dapat_ditandai(): void
    {
        $this->lemburTerkirim();
        $notif = Notifikasi::query()->where('id_penerima', $this->pic->getKey())->sole();

        $this->actingAs($this->karyawan)->post(route('notifikasi.baca', $notif))->assertForbidden();
        $this->assertFalse($notif->fresh()->dibaca);

        $this->actingAs($this->pic)->post(route('notifikasi.baca', $notif))->assertRedirect();
        $this->assertTrue($notif->fresh()->dibaca);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['m.beranda', 'm.presensi.index', 'admin.dashboard', 'notifikasi.index'] as $rute) {
            $this->get(route($rute))->assertRedirect(route('login'));
        }
    }

    public function test_hr_tidak_dapat_menonaktifkan_diri_sendiri(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.aktif', $this->hr))->assertForbidden();
        $this->assertTrue($this->hr->fresh()->aktif);
    }
}
