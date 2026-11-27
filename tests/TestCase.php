<?php

namespace Tests;

use App\Enums\AksiKeputusan;
use App\Models\Karyawan;
use App\Models\LokasiKerja;
use App\Models\PengajuanDinas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Services\AlurPersetujuan;
use App\Services\DinasService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected Karyawan $hr;

    protected Karyawan $pic;

    protected Karyawan $picLain;

    protected Karyawan $karyawan;

    protected Karyawan $karyawanLain;

    protected LokasiKerja $lokasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::fake();
        // Tes tidak bergantung pada layanan Node yang kebetulan hidup atau mati di komputer penguji.
        Cache::put('realtime-tersedia', true, 3600);
        Storage::fake('local');
        // Kamis, 22 Oktober 2026 pukul 07:55: sebelum batas terlambat, sama dengan data contoh desain.
        Carbon::setTestNow('2026-10-22 07:55:00');

        $this->hr = Karyawan::factory()->hr()->create();
        $this->pic = Karyawan::factory()->pic()->create();
        $this->picLain = Karyawan::factory()->pic()->create();
        $this->karyawan = Karyawan::factory()->bawahan($this->pic)->create();
        $this->karyawanLain = Karyawan::factory()->bawahan($this->picLain)->create();
        $this->lokasi = LokasiKerja::create(['nama' => 'Area Produksi A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_m' => 25, 'aktif' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function foto(): UploadedFile
    {
        return UploadedFile::fake()->image('wajah.jpg', 64, 64);
    }

    protected function bukti(string $nama = 'surat.pdf', int $kb = 100, string $tipe = 'application/pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $kb, $tipe);
    }

    protected function dataLembur(array $timpa = []): array
    {
        return [...[
            'no_po' => 'PO-PSI-26001',
            'id_lokasi' => $this->lokasi->getKey(),
            'jenis_hari' => 'hari_kerja',
            'uraian' => 'Penyelesaian target produksi.',
            'jadwal' => [['tanggal' => '2026-10-26', 'jam_mulai' => '17:00', 'jam_selesai' => '20:00']],
        ], ...$timpa];
    }

    protected function dataDadakan(array $timpa = []): array
    {
        return [...[
            'no_po' => 'PO-PSI-26001',
            'id_lokasi' => $this->lokasi->getKey(),
            'alasan_mendesak' => 'Pesanan pelanggan mundur.',
            'uraian' => 'Finishing panel.',
            'jadwal' => [['tanggal' => '2026-10-22', 'jam_mulai' => '17:00', 'jam_selesai' => '21:00']],
        ], ...$timpa];
    }

    protected function dataIzin(array $timpa = []): array
    {
        return [...[
            'aksi' => 'kirim',
            'jenis' => 'sakit',
            'tgl_mulai' => '2026-10-22',
            'tgl_selesai' => '2026-10-23',
            'alasan' => 'Demam tinggi.',
            'bukti' => [$this->bukti()],
        ], ...$timpa];
    }

    protected function dataDinas(array $timpa = []): array
    {
        return [...[
            'id_karyawan' => $this->karyawan->getKey(),
            'jenis_tujuan' => 'luar_kota',
            'tujuan' => 'Surabaya',
            'keperluan' => 'Kunjungan pelanggan',
            'tgl_mulai' => '2026-10-22',
            'tgl_selesai' => '2026-10-23',
        ], ...$timpa];
    }

    /** Dinas luar yang sudah diajukan PIC (atau pengaju lain) dan disetujui HR, siap diberi QR. */
    protected function dinasDisetujui(array $timpa = [], ?Karyawan $pengaju = null): PengajuanDinas
    {
        $dinas = app(DinasService::class)->ajukan($pengaju ?? $this->pic, $this->dataDinas($timpa));

        // Dinas yang diajukan HR untuk PIC sudah langsung disetujui; selain itu HR yang memutus.
        if ($dinas->status->value !== 'disetujui') {
            app(AlurPersetujuan::class)->putuskan($dinas, $this->hr, AksiKeputusan::Setujui);
        }

        return $dinas->refresh();
    }

    protected function lemburTerkirim(?Karyawan $pemilik = null): PengajuanLembur
    {
        $this->actingAs($pemilik ?? $this->karyawan)->post(route('m.lembur.store'), $this->dataLembur())->assertRedirect();

        return PengajuanLembur::query()->latest('id_lembur')->firstOrFail();
    }

    protected function izinTerkirim(?Karyawan $pemilik = null): PengajuanIzin
    {
        $this->actingAs($pemilik ?? $this->karyawan)->post(route('m.izin.store'), $this->dataIzin())->assertRedirect();

        return PengajuanIzin::query()->latest('id_izin')->firstOrFail();
    }
}
