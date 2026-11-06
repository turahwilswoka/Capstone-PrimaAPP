<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan as Status;
use App\Models\PengajuanIzin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IzinTest extends TestCase
{
    public function test_pengajuan_valid_masuk_ke_pic_dengan_prefiks_sesuai_jenis(): void
    {
        foreach (['izin' => 'IZN-2610-0001', 'sakit' => 'SKT-2610-0001', 'cuti' => 'CUT-2610-0001'] as $jenis => $nomor) {
            $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['jenis' => $jenis]))->assertRedirect()->assertSessionHasNoErrors();

            $izin = PengajuanIzin::query()->latest('id_izin')->first();
            $this->assertSame($nomor, $izin->no_pengajuan);
            $this->assertSame(Status::MenungguPic, $izin->status);
        }
    }

    public function test_tanpa_alasan_ditolak(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['alasan' => '']))
            ->assertSessionHasErrors(['alasan' => 'Alasan wajib diisi.']);

        $this->assertSame(0, PengajuanIzin::query()->count());
    }

    public function test_tanpa_bukti_ditolak(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['bukti' => []]))
            ->assertSessionHasErrors(['bukti' => 'Lampirkan minimal 1 bukti.']);

        $this->assertSame(0, PengajuanIzin::query()->count());
    }

    public function test_tanggal_selesai_tidak_boleh_sebelum_mulai(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['tgl_mulai' => '2026-10-23', 'tgl_selesai' => '2026-10-22']))
            ->assertSessionHasErrors('tgl_selesai');
    }

    public function test_enam_berkas_hanya_lima_diambil_dan_pengguna_diberi_tahu(): void
    {
        $berkas = array_map(fn ($i) => $this->bukti("bukti{$i}.pdf"), range(1, 6));

        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['bukti' => $berkas]))
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('toast', fn ($p) => str_contains($p, '5 berkas pertama'));

        $izin = PengajuanIzin::query()->sole();
        $this->assertSame(5, $izin->bukti()->count());
        $this->assertSame('bukti1.pdf', $izin->bukti()->first()->nama_berkas);
        $this->assertFalse($izin->bukti()->where('nama_berkas', 'bukti6.pdf')->exists());
    }

    public function test_tipe_selain_pdf_jpg_png_ditolak(): void
    {
        foreach ([['virus.exe', 'application/x-msdownload'], ['catatan.txt', 'text/plain'], ['skrip.pdf', 'text/x-php']] as [$nama, $tipe]) {
            $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['bukti' => [$this->bukti($nama, 10, $tipe)]]))
                ->assertSessionHasErrors('bukti.0');
        }

        $this->assertSame(0, PengajuanIzin::query()->count());
    }

    public function test_jpg_dan_png_diterima(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin([
            'bukti' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(2, PengajuanIzin::query()->sole()->bukti()->count());
    }

    public function test_berkas_di_atas_5_mb_ditolak(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['bukti' => [$this->bukti('besar.pdf', 5121)]]))
            ->assertSessionHasErrors(['bukti.0' => 'Ukuran berkas maksimal 5 MB.']);

        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin(['bukti' => [$this->bukti('pas.pdf', 5120)]]))
            ->assertSessionHasNoErrors();
    }

    public function test_draf_tersimpan_tanpa_bukti_tetapi_tidak_dapat_dikirim_tanpa_bukti(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), ['aksi' => 'draf', 'jenis' => 'izin'])->assertRedirect()->assertSessionHasNoErrors();

        $izin = PengajuanIzin::query()->sole();
        $this->assertSame(Status::Draf, $izin->status);

        $this->put(route('m.izin.update', $izin), $this->dataIzin(['jenis' => 'izin', 'bukti' => []]))
            ->assertSessionHasErrors(['bukti' => 'Lampirkan minimal 1 bukti.']);
        $this->assertSame(Status::Draf, $izin->fresh()->status);

        $this->put(route('m.izin.update', $izin), $this->dataIzin(['jenis' => 'izin']))->assertSessionHasNoErrors();
        $this->assertSame(Status::MenungguPic, $izin->fresh()->status);
    }

    public function test_bukti_tersimpan_dapat_dihapus_saat_revisi_dan_batas_lima_tetap_berlaku(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), [...$this->dataIzin(['aksi' => 'draf', 'bukti' => array_map(fn ($i) => $this->bukti("b{$i}.pdf"), range(1, 4))])]);
        $izin = PengajuanIzin::query()->sole();
        $lama = $izin->bukti()->first();

        $this->put(route('m.izin.update', $izin), $this->dataIzin([
            'aksi' => 'draf',
            'hapus_bukti' => [$lama->getKey()],
            'bukti' => [$this->bukti('c1.pdf'), $this->bukti('c2.pdf'), $this->bukti('c3.pdf')],
        ]))->assertSessionHasNoErrors();

        // 4 lama - 1 dihapus + maksimal 2 baru dari 3 yang dipilih.
        $this->assertSame(5, $izin->bukti()->count());
        $this->assertFalse($izin->bukti()->whereKey($lama->getKey())->exists());
        Storage::disk('local')->assertMissing($lama->path_berkas);
    }

    public function test_tidak_dapat_menghapus_bukti_pengajuan_lain_lewat_revisi(): void
    {
        $milikLain = $this->izinTerkirim($this->karyawanLain)->bukti()->first();
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), ['aksi' => 'draf', 'jenis' => 'izin']);
        $izin = PengajuanIzin::query()->where('id_karyawan', $this->karyawan->getKey())->sole();

        $this->put(route('m.izin.update', $izin), $this->dataIzin(['aksi' => 'draf', 'hapus_bukti' => [$milikLain->getKey()]]));

        $this->assertNotNull($milikLain->fresh());
    }

    public function test_berkas_tersimpan_terenkripsi_dan_tersaji_utuh(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin([
            'bukti' => [UploadedFile::fake()->createWithContent('asli.pdf', '%PDF-1.4 isi rahasia')->mimeType('application/pdf')],
        ]))->assertSessionHasNoErrors();

        $bukti = PengajuanIzin::query()->sole()->bukti()->sole();

        $this->assertStringNotContainsString('isi rahasia', Storage::disk('local')->get($bukti->path_berkas));
        $this->get(route('berkas.bukti', $bukti))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('%PDF-1.4 isi rahasia', $this->get(route('berkas.bukti', $bukti))->getContent());
    }

    public function test_jumlah_hari_inklusif(): void
    {
        $this->assertSame(2, $this->izinTerkirim()->jumlahHari());
    }
}
