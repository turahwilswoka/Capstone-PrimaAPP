<?php

namespace Tests\Feature;

use App\Support\HakAkses;
use Tests\TestCase;

/** Halaman Hak Akses tidak boleh menyimpang dari aplikasi: setiap baris yang punya rute diuji untuk ketiga peran. */
class HakAksesTest extends TestCase
{
    public function test_matriks_sesuai_dengan_rute_sungguhan_untuk_setiap_peran(): void
    {
        $akun = ['karyawan' => $this->karyawan, 'pic' => $this->pic, 'hr' => $this->hr];
        $diuji = 0;

        foreach (HakAkses::matriks() as $baris) {
            foreach ($baris as $b) {
                if (! isset($b['rute'])) {
                    continue;
                }

                foreach ($akun as $peran => $pengguna) {
                    $respons = $this->actingAs($pengguna)->get(route($b['rute']));
                    HakAkses::diizinkan($b[$peran])
                        ? $respons->assertOk()
                        : $respons->assertForbidden();
                    $diuji++;
                }
            }
        }

        $this->assertGreaterThan(40, $diuji, 'Matriks harus punya banyak baris yang benar-benar diuji.');
    }

    public function test_setiap_baris_punya_nilai_untuk_ketiga_peran(): void
    {
        foreach (HakAkses::matriks() as $kelompok => $baris) {
            $this->assertNotEmpty($baris, $kelompok);
            foreach ($baris as $b) {
                foreach (['fitur', 'karyawan', 'pic', 'hr'] as $kunci) {
                    $this->assertNotSame('', trim($b[$kunci] ?? ''), "{$b['fitur']} tidak punya nilai {$kunci}");
                }
            }
        }
    }

    public function test_batasan_inti_antara_pic_dan_hr(): void
    {
        $nilai = collect(HakAkses::matriks())->flatten(1)->keyBy('fitur');

        // Hanya HR yang memutus dinas luar dan mengelola akun; PIC tidak.
        $this->assertSame(HakAkses::TIDAK, $nilai['Menyetujui, menolak, atau mengembalikan dinas luar']['pic']);
        $this->assertSame('Ya', $nilai['Menyetujui, menolak, atau mengembalikan dinas luar']['hr']);
        $this->assertSame(HakAkses::TIDAK, $nilai['Mengelola akun (buat, ubah, nonaktifkan)']['pic']);
        $this->assertSame('Ya', $nilai['Mengelola akun (buat, ubah, nonaktifkan)']['hr']);
        // Akun HR tunggal: siapa pun, termasuk HR, tidak dapat membuat HR lain.
        $this->assertSame(
            [HakAkses::TIDAK, HakAkses::TIDAK, HakAkses::TIDAK],
            array_values(array_intersect_key($nilai['Membuat akun HR lain (akun HR bersifat tunggal)'], array_flip(['karyawan', 'pic', 'hr']))),
        );
    }

    public function test_halaman_terbuka_untuk_pic_dan_hr_serta_menampilkan_isi(): void
    {
        foreach ([$this->pic, $this->hr] as $pengguna) {
            $this->actingAs($pengguna)->get(route('admin.hak-akses'))->assertOk()
                ->assertSee('Hak Akses')->assertSee('akun tunggal')
                ->assertSee('Menyetujui, menolak, atau mengembalikan dinas luar')
                ->assertSee('Membuat akun PIC dan memindahkan anggota tim ke PIC itu')
                ->assertSee('Akun HR bersifat tunggal');
        }
    }

    public function test_karyawan_dan_tamu_tidak_dapat_membuka_halaman(): void
    {
        $this->actingAs($this->karyawan)->get(route('admin.hak-akses'))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.hak-akses'))->assertRedirect(route('login'));
    }

    public function test_menu_pic_dan_hr_memuat_dinas_luar_dan_hak_akses(): void
    {
        $this->actingAs($this->hr)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Dinas Luar')->assertSee('QR Dinas Luar')->assertSee('Hak Akses');
        $this->actingAs($this->pic)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Pengajuan Dinas Luar')->assertSee('QR Dinas Luar')->assertSee('Hak Akses')->assertDontSee('Data Karyawan');
    }
}
