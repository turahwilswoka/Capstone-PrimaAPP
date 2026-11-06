<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_login_dengan_nik_atau_email_mengarah_sesuai_peran(): void
    {
        $this->post(route('login'), ['login' => $this->karyawan->nik, 'password' => 'Password123!'])->assertRedirect(route('m.beranda'));
        $this->post(route('logout'));

        $this->post(route('login'), ['login' => $this->karyawan->email, 'password' => 'Password123!'])->assertRedirect(route('m.beranda'));
        $this->post(route('logout'));

        $this->post(route('login'), ['login' => $this->pic->email, 'password' => 'Password123!'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'));

        $this->post(route('login'), ['login' => $this->hr->email, 'password' => 'Password123!'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_indonesia(): void
    {
        $this->post(route('login'), ['login' => $this->karyawan->nik, 'password' => 'salah'])
            ->assertSessionHasErrors(['login' => 'NIK/email atau kata sandi salah.']);
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $this->karyawan->update(['aktif' => false]);

        $this->post(route('login'), ['login' => $this->karyawan->nik, 'password' => 'Password123!'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_keluar_pada_request_berikutnya(): void
    {
        $this->actingAs($this->karyawan)->get(route('m.beranda'))->assertOk();
        $this->karyawan->update(['aktif' => false]);

        $this->get(route('m.beranda'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_throttle_setelah_lima_percobaan(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post(route('login'), ['login' => $this->karyawan->nik, 'password' => 'salah']);
        }

        $this->post(route('login'), ['login' => $this->karyawan->nik, 'password' => 'Password123!'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_tidak_ada_registrasi_publik_atau_tabel_reset(): void
    {
        $this->get('/register')->assertNotFound();
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_ganti_kata_sandi(): void
    {
        $this->actingAs($this->karyawan)->put(route('m.profil.sandi'), ['sandi_lama' => 'salah', 'password' => 'SandiBaru123!', 'password_confirmation' => 'SandiBaru123!'])
            ->assertSessionHasErrors('sandi_lama');

        $this->put(route('m.profil.sandi'), ['sandi_lama' => 'Password123!', 'password' => 'SandiBaru123!', 'password_confirmation' => 'SandiBaru123!'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('SandiBaru123!', Karyawan::find($this->karyawan->getKey())->password));
    }
}
