<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan as Status;
use App\Models\Notifikasi;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Services\RealtimeNotifier;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Regresi untuk temuan audit setelah uji coba pengguna. */
class AuditTest extends TestCase
{
    public function test_layanan_realtime_mati_tidak_dihubungi_dan_halaman_tanpa_meta_realtime(): void
    {
        Cache::put('realtime-tersedia', false, 3600);

        app(RealtimeNotifier::class)->emit('user:1', 'notif', []);
        Http::assertNothingSent();

        $this->actingAs($this->karyawan)->get(route('m.beranda'))->assertOk()
            ->assertDontSee('name="realtime-url"', false)
            ->assertSee('name="notifikasi-ringkas"', false);
    }

    public function test_layanan_realtime_hidup_memberi_meta_realtime(): void
    {
        $this->actingAs($this->karyawan)->get(route('m.beranda'))->assertOk()->assertSee('name="realtime-url"', false);
    }

    public function test_halaman_login_tanpa_atribut_autofocus(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee(' autofocus', false)->assertSee('data-fokus-awal', false);
    }

    public function test_pencarian_mencakup_bulan_sebelumnya(): void
    {
        $lama = $this->lemburTerkirim();
        Carbon::setTestNow('2026-11-10 09:00:00');

        // Nomor juga tampil di kotak pencarian, jadi yang diperiksa adalah tautan baris tabelnya.
        $baris = route('admin.lembur.show', $lama);

        $this->actingAs($this->hr)->get(route('admin.lembur.index'))->assertOk()->assertDontSee($baris);
        $this->get(route('admin.lembur.index', ['q' => $lama->no_pengajuan]))->assertOk()->assertSee($baris);
        $this->get(route('admin.lembur.index', ['q' => $lama->no_pengajuan, 'dari' => '2026-11-01']))->assertOk()->assertDontSee($baris);
    }

    public function test_membuka_detail_menandai_notifikasinya_dibaca(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan());
        $lembur = PengajuanLembur::query()->sole();
        $notif = Notifikasi::query()->where(['id_penerima' => $this->hr->getKey(), 'jenis' => 'lembur_dadakan'])->sole();

        $this->actingAs($this->hr)->get(route('admin.dashboard'))->assertSee('data-banner-dadakan class="flex', false)->assertSee($lembur->no_pengajuan);
        $this->get(route('admin.lembur.show', $lembur))->assertOk();

        $this->assertTrue($notif->fresh()->dibaca);
        $this->get(route('admin.dashboard'))->assertSee('data-banner-dadakan class="hidden', false);
    }

    public function test_atasan_nonaktif_membuat_pengajuan_langsung_ke_hr(): void
    {
        $this->pic->update(['aktif' => false]);

        $this->assertSame(Status::MenungguHr, $this->lemburTerkirim()->status);
    }

    public function test_atasan_yang_bukan_pic_lagi_membuat_pengajuan_langsung_ke_hr(): void
    {
        $this->pic->update(['peran' => 'karyawan']);

        $this->assertSame(Status::MenungguHr, $this->izinTerkirim()->status);
    }

    public function test_qr_dengan_periode_lewat_ditolak(): void
    {
        $this->actingAs($this->pic)->post(route('admin.qr.store'), [
            'id_karyawan' => $this->karyawan->getKey(), 'jenis_tujuan' => 'luar_kota', 'tujuan' => 'Surabaya',
            'keperluan' => 'Kunjungan', 'berlaku_mulai' => '2026-10-19', 'berlaku_sampai' => '2026-10-21',
        ])->assertSessionHasErrors('berlaku_sampai');
    }

    public function test_bukti_bernama_non_ascii_dapat_diunduh(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.izin.store'), $this->dataIzin([
            'bukti' => [UploadedFile::fake()->create('Surat dökter "asli".pdf', 10, 'application/pdf')],
        ]))->assertSessionHasNoErrors();
        $bukti = PengajuanIzin::query()->sole()->bukti()->sole();

        $respons = $this->get(route('berkas.bukti', [$bukti, 'unduh' => 1]))->assertOk();

        $this->assertStringStartsWith('attachment;', $respons->headers->get('Content-Disposition'));
        $this->assertStringContainsString("filename*=utf-8''", $respons->headers->get('Content-Disposition'));
    }

    public function test_galat_kolom_bertanda_kurung_ditandai_merah(): void
    {
        $this->actingAs($this->karyawan)->from(route('m.lembur.dadakan'))
            ->post(route('m.lembur.dadakan.store'), $this->dataDadakan(['jadwal' => [['tanggal' => '2026-10-22', 'jam_mulai' => '17:00', 'jam_selesai' => '16:00']]]))
            ->assertRedirect(route('m.lembur.dadakan'));

        $this->get(route('m.lembur.dadakan'))->assertOk()
            ->assertSee('Jam selesai harus setelah jam mulai.')
            ->assertSee('value="16:00"', false)
            ->assertSee('kontrol kontrol-galat', false);
    }
}
