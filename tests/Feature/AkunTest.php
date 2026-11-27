<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use Tests\TestCase;

/** Manajemen akun: HR tunggal, hanya HR yang membuat akun Karyawan dan PIC, serta memindahkan anggota tim. */
class AkunTest extends TestCase
{
    private function data(array $timpa = []): array
    {
        return [...[
            'nik' => 'EMP-2026-501', 'nama' => 'PIC Pengganti', 'email' => 'pengganti@primasurface.test', 'password' => 'Password123!',
            'peran' => 'pic', 'jenis' => 'tetap', 'jabatan' => 'Supervisor Produksi', 'departemen' => 'Produksi',
        ], ...$timpa];
    }

    private function jumlahHr(): int
    {
        return Karyawan::query()->where('peran', 'hr')->count();
    }

    public function test_hr_membuat_akun_pic_baru(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data())->assertRedirect(route('admin.karyawan.index'))->assertSessionHasNoErrors();

        $pic = Karyawan::query()->where('nik', 'EMP-2026-501')->sole();
        $this->assertTrue($pic->isPic());
        $this->assertTrue($pic->aktif);
        $this->assertNull($pic->id_atasan, 'PIC tidak punya atasan PIC; atasannya HR.');
    }

    public function test_isian_atasan_diabaikan_untuk_akun_pic(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data(['id_atasan' => $this->pic->getKey()]))->assertSessionHasNoErrors();

        $this->assertNull(Karyawan::query()->where('nik', 'EMP-2026-501')->sole()->id_atasan);
    }

    public function test_akun_hr_tunggal_tidak_dapat_dibuat_dari_aplikasi(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data(['peran' => 'hr']))
            ->assertSessionHasErrors(['peran' => 'Akun HR hanya satu dan tidak dapat dibuat dari aplikasi. Pilih Karyawan atau PIC.']);

        $this->assertSame(1, $this->jumlahHr());
        $this->assertSame(0, Karyawan::query()->where('nik', 'EMP-2026-501')->count());
    }

    public function test_karyawan_atau_pic_tidak_dapat_dinaikkan_menjadi_hr(): void
    {
        foreach ([$this->karyawan, $this->pic] as $akun) {
            $this->actingAs($this->hr)->put(route('admin.karyawan.update', $akun), $this->data(['nik' => $akun->nik, 'email' => $akun->email, 'peran' => 'hr']))
                ->assertSessionHasErrors('peran');
        }

        $this->assertSame(1, $this->jumlahHr());
    }

    public function test_peran_akun_hr_tidak_berubah_walau_formulir_mengirim_peran_lain(): void
    {
        $this->actingAs($this->hr)->put(route('admin.karyawan.update', $this->hr), $this->data(['nik' => $this->hr->nik, 'email' => $this->hr->email, 'peran' => 'karyawan', 'id_atasan' => $this->pic->getKey()]))
            ->assertSessionHasNoErrors();

        $this->hr->refresh();
        $this->assertTrue($this->hr->isHr());
        $this->assertNull($this->hr->id_atasan);
        $this->assertSame('PIC Pengganti', $this->hr->nama, 'Data lain tetap dapat diubah.');
    }

    public function test_akun_hr_tidak_dapat_dinonaktifkan(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.aktif', $this->hr))->assertForbidden();

        $this->assertTrue($this->hr->fresh()->aktif);
    }

    public function test_formulir_tidak_menawarkan_peran_hr(): void
    {
        $this->actingAs($this->hr)->get(route('admin.karyawan.create'))->assertOk()
            ->assertSee('value="pic"', false)->assertSee('value="karyawan"', false)->assertDontSee('value="hr"', false);
        $this->get(route('admin.karyawan.edit', $this->hr))->assertOk()->assertSee('akun tunggal')->assertDontSee('name="peran"', false);
    }

    public function test_hr_memindahkan_anggota_tim_ke_pic_baru(): void
    {
        $anggota = Karyawan::factory()->bawahan($this->pic)->create();

        $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data(['anggota' => [$this->karyawan->getKey(), $anggota->getKey()]]))
            ->assertRedirect()->assertSessionHas('toast', fn ($p) => str_contains($p, '2 anggota tim dipindahkan'));

        $baru = Karyawan::query()->where('nik', 'EMP-2026-501')->sole();
        $this->assertSame($baru->getKey(), $this->karyawan->fresh()->id_atasan);
        $this->assertSame($baru->getKey(), $anggota->fresh()->id_atasan);
        $this->assertSame($this->picLain->getKey(), $this->karyawanLain->fresh()->id_atasan, 'Yang tidak dipilih tidak berubah.');
    }

    public function test_pic_pengganti_dapat_mengurus_dinas_anggota_yang_dipindahkan_sedangkan_pic_lama_tidak(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data(['anggota' => [$this->karyawan->getKey()]]));
        $baru = Karyawan::query()->where('nik', 'EMP-2026-501')->sole();

        $this->actingAs($this->pic)->post(route('admin.dinas.store'), $this->dataDinas())->assertForbidden();
        $this->actingAs($baru)->post(route('admin.dinas.store'), $this->dataDinas())->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_hanya_karyawan_aktif_biasa_yang_dapat_dipindahkan(): void
    {
        $nonaktif = Karyawan::factory()->bawahan($this->pic)->create(['aktif' => false]);

        foreach ([$this->picLain->getKey(), $this->hr->getKey(), $nonaktif->getKey(), 9999] as $id) {
            $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data(['anggota' => [$id]]))->assertSessionHasErrors('anggota.0');
        }

        $this->assertSame(0, Karyawan::query()->where('nik', 'EMP-2026-501')->count());
    }

    public function test_anggota_diabaikan_bila_peran_bukan_pic(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.store'), $this->data(['peran' => 'karyawan', 'anggota' => [$this->karyawan->getKey()]]))->assertSessionHasNoErrors();

        $this->assertSame($this->pic->getKey(), $this->karyawan->fresh()->id_atasan);
    }

    public function test_pic_dengan_anggota_aktif_tidak_dapat_diturunkan_menjadi_karyawan(): void
    {
        $this->actingAs($this->hr)->put(route('admin.karyawan.update', $this->pic), $this->data(['nik' => $this->pic->nik, 'email' => $this->pic->email, 'peran' => 'karyawan']))
            ->assertSessionHasErrors('peran');

        $this->assertTrue($this->pic->fresh()->isPic());

        $this->karyawan->update(['id_atasan' => $this->picLain->getKey()]);
        $this->put(route('admin.karyawan.update', $this->pic), $this->data(['nik' => $this->pic->nik, 'email' => $this->pic->email, 'peran' => 'karyawan']))
            ->assertSessionHasNoErrors();
        $this->assertTrue($this->pic->fresh()->isKaryawan());
    }

    public function test_pic_dengan_anggota_aktif_tidak_dapat_dinonaktifkan_sebelum_timnya_dipindahkan(): void
    {
        $this->actingAs($this->hr)->post(route('admin.karyawan.aktif', $this->pic))->assertSessionHasErrors('aktif');
        $this->assertTrue($this->pic->fresh()->aktif);

        $this->karyawan->update(['id_atasan' => $this->picLain->getKey()]);
        $this->post(route('admin.karyawan.aktif', $this->pic))->assertSessionHasNoErrors();
        $this->assertFalse($this->pic->fresh()->aktif);
    }

    public function test_halaman_daftar_menampilkan_jumlah_anggota_tim_dan_pesan_galat(): void
    {
        $this->actingAs($this->hr)->get(route('admin.karyawan.index'))->assertOk()->assertSee('1 anggota tim')->assertSee('Hanya HR yang mengelola akun');

        $this->post(route('admin.karyawan.aktif', $this->pic));
        $this->followingRedirects()->get(route('admin.karyawan.index'))->assertOk();
    }

    public function test_pic_dan_karyawan_tidak_dapat_mengelola_akun(): void
    {
        foreach ([$this->pic, $this->karyawan] as $akun) {
            $this->actingAs($akun)->get(route('admin.karyawan.index'))->assertForbidden();
            $this->get(route('admin.karyawan.create'))->assertForbidden();
            $this->post(route('admin.karyawan.store'), $this->data())->assertForbidden();
            $this->put(route('admin.karyawan.update', $this->karyawan), $this->data())->assertForbidden();
            $this->post(route('admin.karyawan.aktif', $this->karyawanLain))->assertForbidden();
        }

        $this->assertSame(0, Karyawan::query()->where('nik', 'EMP-2026-501')->count());
    }
}
