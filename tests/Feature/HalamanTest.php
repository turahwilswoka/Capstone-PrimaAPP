<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\LokasiKerja;
use App\Models\PengajuanDinas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\QrDinas;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Memuat setiap halaman dengan data seed; preventLazyLoading aktif sehingga N+1 ikut tertangkap. */
class HalamanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Akun bawaan TestCase dibuang agar jumlah pada data seed persis 17 akun.
        DB::table('karyawan')->delete();
        LokasiKerja::query()->delete();
        Carbon::setTestNow('2026-10-22 08:30:00');
        $this->seed(DatabaseSeeder::class);
    }

    private function akun(string $nama): Karyawan
    {
        return Karyawan::query()->where('nama', $nama)->firstOrFail();
    }

    public function test_seed_sesuai_spesifikasi(): void
    {
        $this->assertSame(17, Karyawan::query()->aktif()->count());
        $this->assertSame(1, Karyawan::query()->where('peran', 'hr')->count());
        $this->assertSame(2, Karyawan::query()->where('peran', 'pic')->count());
        $this->assertSame(14, Karyawan::query()->where('peran', 'karyawan')->count());
        $this->assertSame('hr@primasurface.test', $this->akun('Sari Wulandari')->email);
        $this->assertSame('EMP-2026-001', $this->akun('Andi Pratama')->nik);
        $this->assertSame('Budi Santoso', $this->akun('Andi Pratama')->load('atasan')->atasan->nama);

        $hariIni = Presensi::query()->where('jenis', 'masuk')->whereDate('tanggal', today());
        $this->assertSame(13, $hariIni->clone()->count());
        $this->assertSame(2, $hariIni->clone()->where('terlambat', true)->count());

        foreach (['LMB-2610-0014', 'LMB-2610-0018'] as $no) {
            $this->assertTrue(PengajuanLembur::query()->where('no_pengajuan', $no)->exists());
        }
        foreach (['SKT-2610-0004', 'CUT-2610-0002', 'IZN-2609-0011'] as $no) {
            $this->assertTrue(PengajuanIzin::query()->where('no_pengajuan', $no)->exists());
        }

        $status = QrDinas::query()->get()->mapWithKeys(fn ($q) => [$q->kode => $q->statusTurunan()->label()]);
        $this->assertSame('Aktif', $status['DL-2610-0007']);
        $this->assertSame('Terjadwal', $status['DL-2610-0005']);
        $this->assertSame('Kedaluwarsa', $status['DL-2610-0003']);
        $this->assertSame('Dicabut', $status['DL-2609-0012']);
        $this->assertSame('Terjadwal', $status['DL-2610-0006']);

        // Setiap QR berasal dari dinas yang disetujui HR, dan tokennya dapat diunduh karyawan.
        $this->assertSame(0, QrDinas::query()->whereNull('id_dinas')->count());
        $this->assertSame(0, QrDinas::query()->whereHas('dinas', fn ($d) => $d->where('status', '!=', 'disetujui'))->count());
        $this->assertTrue(QrDinas::query()->where('kode', 'DL-2610-0007')->firstOrFail()->dapatDiunduh());
        $this->assertSame(1, QrDinas::query()->where('kode', 'DL-2610-0006')->where('id_pembuat', $this->akun('Sari Wulandari')->getKey())->count(), 'Dinas PIC diterbitkan HR.');

        $statusDinas = PengajuanDinas::query()->pluck('status', 'no_pengajuan')->map(fn ($s) => $s->value);
        $this->assertSame('menunggu_hr', $statusDinas['DNS-2610-0008']);
        $this->assertSame('dikembalikan', $statusDinas['DNS-2610-0010']);
        $this->assertSame('ditolak', $statusDinas['DNS-2610-0011']);
        $this->assertGreaterThan(1000, Presensi::query()->where('jenis', 'masuk')->whereDate('tanggal', '<', today()->subMonths(2))->count(), 'Presensi bulan-bulan lalu terisi untuk grafik.');
    }

    public function test_seed_tidak_menimpa_bila_dijalankan_ulang(): void
    {
        $this->akun('Andi Pratama')->update(['jabatan' => 'Diubah']);
        $jumlah = PengajuanLembur::query()->count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Diubah', $this->akun('Andi Pratama')->jabatan);
        $this->assertSame($jumlah, PengajuanLembur::query()->count());
    }

    public function test_dashboard_hr_menampilkan_angka_desain(): void
    {
        $this->actingAs($this->akun('Sari Wulandari'))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Total Karyawan')->assertSee('Lembur Menunggu')->assertSee('Perlu tindakan HR')
            ->assertSee('Kehadiran 5 hari kerja terakhir')->assertSee('Saldo cuti tidak ditampilkan')
            ->assertSee('Aktivitas terbaru')->assertSee('MENU ADMIN HR');
    }

    public function test_semua_halaman_hr_terbuka(): void
    {
        $this->actingAs($this->akun('Sari Wulandari'));
        $lembur = PengajuanLembur::query()->where('no_pengajuan', 'LMB-2610-0018')->first();
        $dadakan = PengajuanLembur::query()->where('no_pengajuan', 'LMB-2610-0021')->first();
        $izin = PengajuanIzin::query()->where('no_pengajuan', 'SKT-2610-0006')->first();
        $dinas = fn (string $no) => PengajuanDinas::query()->where('no_pengajuan', $no)->firstOrFail();

        foreach ([
            route('admin.dashboard'), route('admin.dashboard', ['periode' => 'kemarin']),
            route('admin.presensi'), route('admin.presensi', ['tanggal' => '2026-10-21']),
            route('admin.lembur.index'), route('admin.lembur.index', ['status' => 'menunggu_hr', 'q' => 'Andi', 'jenis_hari' => 'hari_kerja', 'departemen' => 'Produksi']),
            route('admin.lembur.show', $lembur), route('admin.lembur.show', $dadakan),
            route('admin.izin.index'), route('admin.izin.show', $izin),
            route('admin.karyawan.index'), route('admin.karyawan.create'), route('admin.karyawan.edit', $this->akun('Andi Pratama')),
            route('admin.rekap'), route('admin.pengaturan'), route('notifikasi.index'),
            route('spl.show', $lembur), route('m.presensi.index'), route('m.riwayat'), route('m.profil'), route('m.beranda'),
            route('admin.dashboard', ['bulan' => '2026-09']), route('admin.hak-akses'), route('m.qr-dinas'),
            route('admin.dinas.index'), route('admin.dinas.index', ['status' => 'menunggu_hr']), route('admin.dinas.create'),
            route('admin.dinas.show', $dinas('DNS-2610-0008')), route('admin.dinas.show', $dinas('DNS-2610-0007')), route('admin.dinas.show', $dinas('DNS-2610-0012')),
            route('admin.qr.index'), route('admin.qr.index', ['qr' => QrDinas::query()->where('kode', 'DL-2610-0007')->value('id_qr')]),
            route('admin.karyawan.edit', $this->akun('Budi Santoso')), route('admin.karyawan.edit', $this->akun('Sari Wulandari')),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_semua_halaman_pic_terbuka_dan_menu_pic(): void
    {
        $this->actingAs($this->akun('Budi Santoso'));
        $lembur = PengajuanLembur::query()->where('no_pengajuan', 'LMB-2610-0017')->first();
        $izin = PengajuanIzin::query()->where('no_pengajuan', 'CUT-2610-0002')->first();

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('MENU PIC')->assertSee('Perlu tindakan PIC');

        foreach ([route('admin.lembur.index'), route('admin.lembur.show', $lembur), route('admin.izin.index'), route('admin.izin.show', $izin),
            route('admin.qr.index'), route('admin.tim'), route('admin.presensi'), route('notifikasi.index'), route('m.presensi.index'),
            route('admin.dinas.index'), route('admin.dinas.create'), route('admin.hak-akses'), route('admin.rekap'), route('m.qr-dinas'),
            route('admin.dinas.show', PengajuanDinas::query()->where('no_pengajuan', 'DNS-2610-0008')->firstOrFail()),
            route('admin.dinas.show', PengajuanDinas::query()->where('no_pengajuan', 'DNS-2610-0007')->firstOrFail()),
            route('admin.dinas.edit', PengajuanDinas::query()->where('no_pengajuan', 'DNS-2610-0010')->firstOrFail()),
            route('admin.qr.index', ['qr' => QrDinas::query()->where('kode', 'DL-2610-0007')->value('id_qr')])] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_semua_halaman_karyawan_terbuka(): void
    {
        $this->actingAs($this->akun('Andi Pratama'));
        $lembur = PengajuanLembur::query()->where('no_pengajuan', 'LMB-2610-0018')->first();
        $dadakan = PengajuanLembur::query()->where('no_pengajuan', 'LMB-2610-0021')->first();
        $izin = PengajuanIzin::query()->where('no_pengajuan', 'SKT-2610-0004')->first();

        $this->get(route('m.beranda'))->assertOk()->assertSee('Presensi Face Scan')->assertSee('Pengajuan saya')->assertSee('Belum presensi');
        $this->get(route('m.qr-dinas'))->assertOk()->assertSee('DL-2610-0007')->assertSee('Unduh QR')->assertSee('<svg', false);
        $this->get(route('m.beranda'))->assertSee('QR dinas luar tersedia');

        foreach ([route('m.presensi.index'), route('m.presensi.scan', ['jenis' => 'masuk']), route('m.presensi.gagal'), route('m.qr.pindai'), route('m.qr.tidak-valid'),
            route('m.lembur.index'), route('m.lembur.index', ['status' => 'menunggu']), route('m.lembur.create'), route('m.lembur.dadakan'),
            route('m.lembur.show', $lembur), route('m.lembur.show', $dadakan), route('spl.show', $lembur),
            route('m.izin.index'), route('m.izin.create'), route('m.izin.show', $izin),
            route('m.riwayat'), route('m.riwayat', ['bulan' => '2026-09']), route('m.profil'), route('notifikasi.index')] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_detail_lembur_sesuai_data_desain(): void
    {
        $lembur = PengajuanLembur::query()->where('no_pengajuan', 'LMB-2610-0018')->first();

        $this->actingAs($this->akun('Sari Wulandari'))->get(route('admin.lembur.show', $lembur))->assertOk()
            ->assertSee('Kembalikan untuk Revisi')->assertSee('Tolak')->assertSee('Setujui')
            ->assertSee('Disetujui PIC')->assertSee('Menunggu HR')->assertSee('Dari karyawan: Target produksi akhir bulan.');
    }

    public function test_format_tanggal_indonesia(): void
    {
        $this->actingAs($this->akun('Andi Pratama'))->get(route('m.beranda'))->assertOk()->assertSee('Kamis, 22 Oktober 2026');
    }

    public function test_halaman_403_dan_404_berbahasa_indonesia(): void
    {
        $this->actingAs($this->akun('Andi Pratama'))->get(route('admin.dashboard'))->assertForbidden()->assertSee('Akses ditolak');
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_tambah_ubah_nonaktifkan_karyawan(): void
    {
        $this->actingAs($this->akun('Sari Wulandari'));
        $data = ['nik' => 'EMP-2026-099', 'nama' => 'Karyawan Baru', 'email' => 'baru@primasurface.test', 'password' => 'Password123!', 'peran' => 'karyawan', 'jenis' => 'harian', 'jabatan' => 'Operator', 'departemen' => 'Produksi', 'id_atasan' => $this->akun('Budi Santoso')->getKey()];

        $this->post(route('admin.karyawan.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $baru = $this->akun('Karyawan Baru');

        $this->put(route('admin.karyawan.update', $baru), [...$data, 'password' => '', 'jabatan' => 'Operator Senior'])->assertSessionHasNoErrors();
        $this->assertSame('Operator Senior', $baru->fresh()->jabatan);
        $this->assertTrue(password_verify('Password123!', $baru->fresh()->password));

        $this->post(route('admin.karyawan.aktif', $baru))->assertRedirect();
        $this->assertFalse($baru->fresh()->aktif);
        $this->assertNotNull($baru->fresh());

        $this->post(route('admin.karyawan.store'), $data)->assertSessionHasErrors(['nik', 'email']);
    }

    public function test_pengaturan_dapat_diubah_dan_lokasi_dikelola(): void
    {
        $this->actingAs($this->akun('Sari Wulandari'));

        $this->put(route('admin.pengaturan.update'), ['toleransi_menit' => 5, 'alur_persetujuan' => 'hr_saja', 'face_sim' => 'acak'])->assertSessionHasNoErrors();
        $this->assertSame('5', Pengaturan::nilai('toleransi_menit'));
        $this->assertSame('acak', Pengaturan::nilai('face_sim'));

        $lokasi = LokasiKerja::query()->where('nama', 'Area Produksi A')->first();
        $this->put(route('admin.lokasi.update', $lokasi), ['nama' => 'Area Produksi A', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_m' => 50, 'aktif' => 1])->assertSessionHasNoErrors();
        $this->assertSame(50, $lokasi->fresh()->radius_m);

        $this->post(route('admin.lokasi.store'), ['nama' => 'Area Baru', 'latitude' => 'bukan', 'longitude' => 106.9, 'radius_m' => 25])->assertSessionHasErrors('latitude');
    }
}
