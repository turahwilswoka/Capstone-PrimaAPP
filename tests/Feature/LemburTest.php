<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan as Status;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\PengajuanLembur;
use Carbon\Carbon;
use Tests\TestCase;

class LemburTest extends TestCase
{
    private function baris(string $mulai = '17:00', string $selesai = '20:00', string $tanggal = '2026-10-26'): array
    {
        return ['tanggal' => $tanggal, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai];
    }

    public function test_pengajuan_valid_masuk_ke_pic_dengan_nomor_urut(): void
    {
        $lembur = $this->lemburTerkirim();

        $this->assertSame('LMB-2610-0001', $lembur->no_pengajuan);
        $this->assertSame(Status::MenungguPic, $lembur->status);
        $this->assertSame(1, $lembur->jadwal()->count());

        $this->assertSame('LMB-2610-0002', $this->lemburTerkirim()->no_pengajuan);
    }

    public function test_nomor_berganti_urutan_tiap_bulan(): void
    {
        $this->lemburTerkirim();
        Carbon::setTestNow('2026-11-02 09:00:00');

        $this->assertSame('LMB-2611-0001', $this->lemburTerkirim()->no_pengajuan);
    }

    public function test_jam_selesai_harus_setelah_jam_mulai(): void
    {
        foreach ([['17:00', '16:00'], ['17:00', '17:00']] as [$mulai, $selesai]) {
            $this->actingAs($this->karyawan)
                ->post(route('m.lembur.store'), $this->dataLembur(['jadwal' => [$this->baris($mulai, $selesai)]]))
                ->assertSessionHasErrors(['jadwal.0.jam_selesai' => 'Jam selesai harus setelah jam mulai.']);
        }

        $this->assertSame(0, PengajuanLembur::query()->count());
    }

    public function test_minimal_satu_jadwal(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.store'), $this->dataLembur(['jadwal' => []]))
            ->assertSessionHasErrors('jadwal');
    }

    public function test_maksimal_delapan_jadwal(): void
    {
        $delapan = array_fill(0, 8, $this->baris());

        $this->actingAs($this->karyawan)->post(route('m.lembur.store'), $this->dataLembur(['jadwal' => $delapan]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(8, PengajuanLembur::query()->sole()->jadwal()->count());

        $this->post(route('m.lembur.store'), $this->dataLembur(['jadwal' => [...$delapan, $this->baris()]]))->assertSessionHasErrors('jadwal');
        $this->assertSame(1, PengajuanLembur::query()->count());
    }

    public function test_kolom_wajib_lembur(): void
    {
        $this->actingAs($this->karyawan)
            ->post(route('m.lembur.store'), $this->dataLembur(['no_po' => '', 'uraian' => '', 'jenis_hari' => 'lainnya']))
            ->assertSessionHasErrors(['no_po', 'uraian', 'jenis_hari']);
    }

    public function test_draf_tersimpan_tanpa_jadwal_dan_tidak_masuk_alur(): void
    {
        $this->actingAs($this->karyawan)
            ->post(route('m.lembur.store'), $this->dataLembur(['aksi' => 'draf', 'uraian' => '', 'jadwal' => [['tanggal' => '', 'jam_mulai' => '17:00', 'jam_selesai' => '20:00']]]))
            ->assertRedirect();

        $lembur = PengajuanLembur::query()->sole();
        $this->assertSame(Status::Draf, $lembur->status);
        $this->assertSame(0, $lembur->riwayat()->count());
        $this->assertSame(0, Notifikasi::query()->count());
    }

    public function test_pratinjau_tidak_menyimpan_data(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.pratinjau'), $this->dataLembur())
            ->assertOk()->assertSee('SURAT PERINTAH LEMBUR')->assertSee('PO-PSI-26001');

        $this->assertSame(0, PengajuanLembur::query()->count());
    }

    public function test_dadakan_harus_satu_jadwal(): void
    {
        $baris = $this->baris(tanggal: '2026-10-22');

        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan(['jadwal' => [$baris, $baris]]))
            ->assertSessionHasErrors('jadwal');
        $this->post(route('m.lembur.dadakan.store'), $this->dataDadakan(['jadwal' => []]))->assertSessionHasErrors('jadwal');
    }

    public function test_dadakan_harus_hari_ini(): void
    {
        $this->actingAs($this->karyawan)
            ->post(route('m.lembur.dadakan.store'), $this->dataDadakan(['jadwal' => [$this->baris(tanggal: '2026-10-23')]]))
            ->assertSessionHasErrors('jadwal.0.tanggal');

        $this->assertSame(0, PengajuanLembur::query()->count());
    }

    public function test_dadakan_butuh_alasan(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan(['alasan_mendesak' => '']))
            ->assertSessionHasErrors('alasan_mendesak');
    }

    public function test_dadakan_langsung_menunggu_hr_dengan_notifikasi_dan_tiga_riwayat(): void
    {
        $hrKedua = Karyawan::factory()->hr()->create();

        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan())->assertRedirect();

        $lembur = PengajuanLembur::query()->sole();
        $this->assertTrue($lembur->is_dadakan);
        $this->assertSame(Status::MenungguHr, $lembur->status);

        foreach ([$this->hr, $hrKedua] as $hr) {
            $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $hr->getKey(), 'jenis' => 'lembur_dadakan'])->count());
        }
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->pic->getKey(), 'jenis' => 'lembur_dadakan_info'])->count());

        $this->assertSame(
            ['diajukan', 'notifikasi_terkirim', 'diketahui'],
            $lembur->riwayat()->get()->map(fn ($r) => $r->keputusan->value)->all(),
        );
    }

    public function test_detail_dadakan_menampilkan_linimasa_sesuai_desain(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan());
        $lembur = PengajuanLembur::query()->sole();

        $this->get(route('m.lembur.show', $lembur))->assertOk()
            ->assertSee('Riwayat dan notifikasi')->assertSee('Diajukan')
            ->assertSee('Notifikasi langsung ke HR terkirim')->assertSee('PIC mengetahui')
            ->assertSee('Menunggu keputusan HR');
    }

    public function test_pdf_spl_dapat_diunduh_dan_nama_manager_dikosongkan(): void
    {
        $lembur = $this->lemburTerkirim();

        $respons = $this->get(route('spl.pdf', $lembur))->assertOk();

        $this->assertStringStartsWith('%PDF', $respons->getContent());
        $this->assertStringContainsString('SPL-LMB-2610-0001.pdf', $respons->headers->get('Content-Disposition'));

        $html = view('spl.pdf', ['lembur' => $lembur->load('jadwal', 'lokasi', 'karyawan.atasan')])->render();
        $this->assertStringContainsString('( ............................ )', $html);
        $this->assertStringContainsString('( '.$this->pic->nama.' )', $html);
        $this->assertStringContainsString('( '.$this->karyawan->nama.' )', $html);
        $this->assertStringContainsString('Status pengajuan: Menunggu PIC', $html);
    }

    public function test_spl_tidak_tersedia_untuk_draf(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.store'), $this->dataLembur(['aksi' => 'draf']));
        $lembur = PengajuanLembur::query()->sole();

        $this->get(route('spl.show', $lembur))->assertForbidden();
        $this->get(route('spl.pdf', $lembur))->assertForbidden();
    }

    public function test_ekspor_csv_mengikuti_filter_dan_lingkup_pic(): void
    {
        $lembur = $this->lemburTerkirim();
        $lain = $this->lemburTerkirim($this->karyawanLain);

        $isi = $this->actingAs($this->pic)->get(route('admin.lembur.ekspor'))->assertOk()->streamedContent();

        $this->assertStringContainsString($lembur->no_pengajuan, $isi);
        $this->assertStringNotContainsString($lain->no_pengajuan, $isi);
    }
}
