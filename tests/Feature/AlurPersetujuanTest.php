<?php

namespace Tests\Feature;

use App\Enums\AksiKeputusan;
use App\Enums\StatusPengajuan as Status;
use App\Exceptions\TransisiTidakSah;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\PengajuanLembur;
use App\Models\Pengaturan;
use App\Services\AlurPersetujuan;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AlurPersetujuanTest extends TestCase
{
    private function putuskan(Karyawan $aktor, PengajuanLembur $l, string $aksi, ?string $catatan = 'Catatan uji.'): TestResponse
    {
        return $this->actingAs($aktor)->post(route('admin.lembur.putuskan', $l), ['aksi' => $aksi, 'catatan' => $catatan]);
    }

    public function test_alur_lengkap_karyawan_pic_hr_disetujui(): void
    {
        $l = $this->lemburTerkirim();
        $this->assertSame(Status::MenungguPic, $l->status);

        $this->putuskan($this->pic, $l, 'setujui')->assertRedirect();
        $this->assertSame(Status::MenungguHr, $l->fresh()->status);

        $this->putuskan($this->hr, $l, 'setujui')->assertRedirect();
        $this->assertSame(Status::Disetujui, $l->fresh()->status);

        $this->assertSame(['diajukan', 'disetujui', 'disetujui'], $l->riwayat()->get()->map(fn ($r) => $r->keputusan->value)->all());
        $this->assertSame(['karyawan', 'pic', 'hr'], $l->riwayat()->pluck('tahap')->all());
    }

    public function test_pic_menolak_menjadi_status_akhir(): void
    {
        $l = $this->lemburTerkirim();
        $this->putuskan($this->pic, $l, 'tolak', 'Target belum sesuai.')->assertRedirect();

        $this->assertSame(Status::Ditolak, $l->fresh()->status);
        $this->assertSame('Target belum sesuai.', $l->riwayat()->get()->last()->catatan);
        $this->putuskan($this->hr, $l, 'setujui')->assertForbidden();
    }

    public function test_hr_menolak_dan_mengembalikan(): void
    {
        $ditolak = $this->lemburTerkirim();
        $this->putuskan($this->pic, $ditolak, 'setujui');
        $this->putuskan($this->hr, $ditolak, 'tolak', 'Kapasitas penuh.');
        $this->assertSame(Status::Ditolak, $ditolak->fresh()->status);

        $kembali = $this->lemburTerkirim();
        $this->putuskan($this->pic, $kembali, 'setujui');
        $this->putuskan($this->hr, $kembali, 'kembalikan', 'Lengkapi target.');
        $this->assertSame(Status::Dikembalikan, $kembali->fresh()->status);
    }

    public function test_pic_mengembalikan(): void
    {
        $l = $this->lemburTerkirim();
        $this->putuskan($this->pic, $l, 'kembalikan', 'Lengkapi uraian.');

        $this->assertSame(Status::Dikembalikan, $l->fresh()->status);
    }

    public function test_status_akhir_disetujui_tidak_dapat_diubah_lagi(): void
    {
        $l = $this->lemburTerkirim();
        $this->putuskan($this->pic, $l, 'setujui');
        $this->putuskan($this->hr, $l, 'setujui');

        $this->putuskan($this->hr, $l, 'tolak', 'Berubah pikiran.')->assertForbidden();
        $this->assertSame(Status::Disetujui, $l->fresh()->status);
        $this->actingAs($this->karyawan)->put(route('m.lembur.update', $l), $this->dataLembur())->assertForbidden();
    }

    public function test_tolak_tanpa_alasan_ditolak(): void
    {
        $l = $this->lemburTerkirim();

        $this->putuskan($this->pic, $l, 'tolak', '')->assertSessionHasErrors(['catatan' => 'Alasan wajib diisi.']);
        $this->putuskan($this->pic, $l, 'tolak', '   ')->assertSessionHasErrors('catatan');

        $this->assertSame(Status::MenungguPic, $l->fresh()->status);
    }

    public function test_kembalikan_tanpa_catatan_ditolak(): void
    {
        $l = $this->lemburTerkirim();

        $this->putuskan($this->pic, $l, 'kembalikan', '')->assertSessionHasErrors(['catatan' => 'Catatan revisi wajib diisi.']);

        $this->assertSame(Status::MenungguPic, $l->fresh()->status);
    }

    public function test_layanan_juga_menolak_keputusan_tanpa_catatan(): void
    {
        $this->expectException(ValidationException::class);

        app(AlurPersetujuan::class)->putuskan($this->lemburTerkirim(), $this->pic, AksiKeputusan::Tolak, '  ');
    }

    public function test_hr_tidak_dapat_melompati_tahap_pic(): void
    {
        $l = $this->lemburTerkirim();

        $this->putuskan($this->hr, $l, 'setujui')->assertForbidden();

        $this->assertSame(Status::MenungguPic, $l->fresh()->status);
    }

    public function test_pic_tidak_dapat_memutus_tahap_hr(): void
    {
        $l = $this->lemburTerkirim();
        $this->putuskan($this->pic, $l, 'setujui');

        $this->putuskan($this->pic, $l, 'setujui')->assertForbidden();
        $this->assertSame(Status::MenungguHr, $l->fresh()->status);
    }

    public function test_pic_lain_tidak_dapat_memutus(): void
    {
        $l = $this->lemburTerkirim();

        $this->putuskan($this->picLain, $l, 'setujui')->assertForbidden();
    }

    public function test_layanan_menolak_transisi_tidak_sah_walau_tanpa_policy(): void
    {
        $this->expectException(TransisiTidakSah::class);

        app(AlurPersetujuan::class)->putuskan($this->lemburTerkirim(), $this->hr, AksiKeputusan::Setujui);
    }

    public function test_draf_tidak_dapat_diputuskan(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.store'), $this->dataLembur(['aksi' => 'draf']));
        $l = PengajuanLembur::query()->sole();

        $this->putuskan($this->pic, $l, 'setujui')->assertForbidden();
        $this->putuskan($this->hr, $l, 'setujui')->assertForbidden();
    }

    public function test_kirim_ulang_setelah_dikembalikan_kembali_ke_tahap_pertama(): void
    {
        $l = $this->lemburTerkirim();
        $this->putuskan($this->pic, $l, 'setujui');
        $this->putuskan($this->hr, $l, 'kembalikan', 'Lengkapi target.');

        $this->actingAs($this->karyawan)->put(route('m.lembur.update', $l), $this->dataLembur(['uraian' => 'Uraian lengkap, target 100 unit.']))->assertRedirect();

        $l->refresh();
        $this->assertSame(Status::MenungguPic, $l->status);
        $this->assertSame('Uraian lengkap, target 100 unit.', $l->uraian);
        $this->assertSame('dikirim_ulang', $l->riwayat()->get()->last()->keputusan->value);
    }

    public function test_kirim_ulang_dadakan_kembali_ke_hr(): void
    {
        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan());
        $l = PengajuanLembur::query()->sole();
        $this->putuskan($this->hr, $l, 'kembalikan', 'Perjelas alasan.');

        $this->actingAs($this->karyawan)->put(route('m.lembur.dadakan.update', $l), $this->dataDadakan())->assertRedirect();

        $this->assertSame(Status::MenungguHr, $l->fresh()->status);
    }

    public function test_alur_hr_saja_melewati_pic(): void
    {
        Pengaturan::atur('alur_persetujuan', 'hr_saja');

        $l = $this->lemburTerkirim();
        $this->assertSame(Status::MenungguHr, $l->status);

        $this->putuskan($this->pic, $l, 'setujui')->assertForbidden();
        $this->putuskan($this->hr, $l, 'setujui')->assertRedirect();
        $this->assertSame(Status::Disetujui, $l->fresh()->status);
    }

    public function test_alur_hr_saja_berlaku_untuk_izin(): void
    {
        Pengaturan::atur('alur_persetujuan', 'hr_saja');

        $this->assertSame(Status::MenungguHr, $this->izinTerkirim()->status);
    }

    public function test_izin_memakai_mesin_status_yang_sama(): void
    {
        $izin = $this->izinTerkirim();

        $this->actingAs($this->pic)->post(route('admin.izin.putuskan', $izin), ['aksi' => 'setujui'])->assertRedirect();
        $this->assertSame(Status::MenungguHr, $izin->fresh()->status);

        $this->actingAs($this->hr)->post(route('admin.izin.putuskan', $izin), ['aksi' => 'setujui'])->assertRedirect();
        $this->assertSame(Status::Disetujui, $izin->fresh()->status);
    }

    public function test_notifikasi_tahap_baru_dan_perubahan_status(): void
    {
        $l = $this->lemburTerkirim();
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->pic->getKey(), 'jenis' => 'pengajuan_masuk'])->count());

        $this->putuskan($this->pic, $l, 'setujui');
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->hr->getKey(), 'jenis' => 'pengajuan_masuk'])->count());
        $this->assertSame(1, Notifikasi::query()->where(['id_penerima' => $this->karyawan->getKey(), 'jenis' => 'status_pengajuan'])->count());
    }
}
