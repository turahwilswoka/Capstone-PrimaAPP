<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    private function kirim(string $jenis = 'masuk', float $lat = -6.2, float $lng = 106.8): TestResponse
    {
        return $this->actingAs($this->karyawan)
            ->withHeader('Accept', 'application/json')
            ->post(route('m.presensi.kirim'), ['jenis' => $jenis, 'lat' => $lat, 'lng' => $lng, 'foto' => $this->foto()]);
    }

    public function test_di_dalam_radius_berhasil_dan_tersimpan(): void
    {
        $this->kirim()->assertOk()->assertJson(['ok' => true]);

        $presensi = Presensi::query()->sole();
        $this->assertSame('gps', $presensi->metode->value);
        $this->assertSame($this->lokasi->getKey(), $presensi->id_lokasi);
        $this->assertSame('berhasil', $presensi->hasil_wajah);
        $this->assertFalse($presensi->terlambat);
    }

    public function test_tepat_di_batas_radius_sah_dan_satu_meter_lebih_ditolak(): void
    {
        $meter = 1 / 111194.92664;

        $this->kirim('masuk', -6.2 + 26 * $meter)->assertOk()->assertJson(['ok' => false, 'kode' => 'luar_area']);
        $this->assertSame(0, Presensi::query()->count());

        $this->kirim('masuk', -6.2 + 25 * $meter)->assertOk();
        $this->assertSame(1, Presensi::query()->count());
    }

    public function test_di_luar_radius_ditolak_dengan_pesan_dan_tidak_tersimpan(): void
    {
        $respons = $this->kirim('masuk', -6.21)->assertOk()->assertJson(['ok' => false, 'kode' => 'luar_area']);

        $this->assertStringContainsString('Anda berada di luar area kerja', $respons->json('alasan'));
        $this->assertStringContainsString('dari Area Produksi A', $respons->json('alasan'));
        $this->assertSame(0, Presensi::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('foto'));
    }

    public function test_wajah_gagal_tidak_tersimpan(): void
    {
        Pengaturan::atur('face_sim', 'gagal');

        $this->kirim()->assertOk()->assertJson(['ok' => false, 'kode' => 'wajah_gagal']);

        $this->assertSame(0, Presensi::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('foto'));
    }

    public function test_masuk_ganda_ditolak(): void
    {
        $this->kirim()->assertOk();
        $this->kirim()->assertOk()->assertJson(['ok' => false, 'kode' => 'ganda']);

        $this->assertSame(1, Presensi::query()->count());
    }

    public function test_pulang_tanpa_masuk_ditolak(): void
    {
        $this->kirim('pulang')->assertOk()->assertJson(['ok' => false, 'kode' => 'belum_masuk']);

        $this->assertSame(0, Presensi::query()->count());
    }

    public function test_pulang_setelah_masuk_berhasil(): void
    {
        $this->kirim()->assertOk();
        Carbon::setTestNow('2026-10-22 17:05:00');
        $this->kirim('pulang')->assertOk();

        $this->assertSame(2, Presensi::query()->count());
    }

    #[DataProvider('kasusTerlambat')]
    public function test_terlambat_mengikuti_toleransi(string $jam, int $toleransi, bool $terlambat): void
    {
        Pengaturan::atur('toleransi_menit', (string) $toleransi);
        Carbon::setTestNow('2026-10-22 '.$jam);

        $this->kirim()->assertOk();

        $this->assertSame($terlambat, Presensi::query()->sole()->terlambat);
    }

    public static function kasusTerlambat(): array
    {
        return [
            'tepat 08.00' => ['08:00:00', 0, false],
            'lewat satu menit tanpa toleransi' => ['08:01:00', 0, true],
            'dalam toleransi' => ['08:05:00', 5, false],
            'lewat toleransi' => ['08:06:00', 5, true],
        ];
    }

    public function test_foto_tersimpan_terenkripsi_di_disk_privat(): void
    {
        $this->kirim()->assertOk();

        $path = Presensi::query()->sole()->path_foto;
        Storage::disk('local')->assertExists($path);
        $this->assertStringNotContainsString('JFIF', Storage::disk('local')->get($path));
    }

    public function test_cek_lokasi_menghitung_jarak_di_server(): void
    {
        $this->actingAs($this->karyawan)->postJson(route('m.presensi.cek-lokasi'), ['lat' => -6.21, 'lng' => 106.8])
            ->assertOk()->assertJson(['sah' => false, 'lokasi' => 'Area Produksi A', 'radius' => 25]);
    }
}
