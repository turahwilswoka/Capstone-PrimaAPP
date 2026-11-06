<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\PengajuanLembur;
use App\Services\RealtimeNotifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RealtimeTest extends TestCase
{
    private function matikanLayanan(): void
    {
        // Http::fake() pada setUp menyimpan callback; yang baru harus didahulukan.
        $factory = Http::getFacadeRoot();
        (new \ReflectionProperty($factory, 'stubCallbacks'))->setValue($factory, collect());
        Http::fake(fn () => throw new ConnectionException('Connection refused'));
    }

    public function test_tidak_melempar_galat_saat_layanan_node_mati(): void
    {
        $this->matikanLayanan();

        app(RealtimeNotifier::class)->emit('user:1', 'notif', ['judul' => 'Uji']);

        $this->addToAssertionCount(1);
    }

    public function test_satu_request_hanya_sekali_menunggu_layanan_yang_mati(): void
    {
        $percobaan = 0;
        $factory = Http::getFacadeRoot();
        (new \ReflectionProperty($factory, 'stubCallbacks'))->setValue($factory, collect());
        Http::fake(function () use (&$percobaan) {
            $percobaan++;
            throw new ConnectionException('Connection refused');
        });

        $layanan = app(RealtimeNotifier::class);
        $layanan->emit('user:1', 'notif', []);
        $layanan->emit('user:2', 'notif', []);
        $layanan->emit('user:3', 'notif', []);

        $this->assertSame(1, $percobaan);
    }

    public function test_tidak_melempar_galat_saat_layanan_membalas_500(): void
    {
        $factory = Http::getFacadeRoot();
        (new \ReflectionProperty($factory, 'stubCallbacks'))->setValue($factory, collect());
        Http::fake(['*' => Http::response('rusak', 500)]);

        app(RealtimeNotifier::class)->emit('user:1', 'notif', ['judul' => 'Uji']);

        $this->addToAssertionCount(1);
    }

    public function test_pengajuan_dadakan_tetap_berhasil_saat_layanan_node_mati(): void
    {
        $this->matikanLayanan();

        $this->actingAs($this->karyawan)->post(route('m.lembur.dadakan.store'), $this->dataDadakan())->assertRedirect();

        $this->assertSame('menunggu_hr', PengajuanLembur::query()->sole()->status->value);
        $this->assertSame(1, Notifikasi::query()->where('id_penerima', $this->hr->getKey())->count());
    }

    public function test_memanggil_emit_dengan_rahasia_dan_isi_yang_benar(): void
    {
        config(['presensi.realtime.url' => 'http://realtime.test', 'presensi.realtime.secret' => 'rahasia']);

        app(RealtimeNotifier::class)->emit('peran:hr', 'notif', ['judul' => 'Uji']);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://realtime.test/emit'
            && $r->hasHeader('X-Secret', 'rahasia')
            && $r['room'] === 'peran:hr' && $r['event'] === 'notif' && $r['data']['judul'] === 'Uji');
    }

    public function test_token_memuat_id_peran_kedaluwarsa_dan_hmac(): void
    {
        config(['presensi.realtime.secret' => 'rahasia']);

        [$isi, $tanda] = explode('.', app(RealtimeNotifier::class)->token(7, 'hr'));
        [$id, $peran, $kedaluwarsa] = explode('.', base64_decode($isi));

        $this->assertSame(['7', 'hr'], [$id, $peran]);
        $this->assertSame(now()->addHours(12)->timestamp, (int) $kedaluwarsa);
        $this->assertSame(hash_hmac('sha256', $isi, 'rahasia'), $tanda);
    }

    public function test_ringkas_mengembalikan_jumlah_belum_dibaca(): void
    {
        $this->lemburTerkirim();

        $this->actingAs($this->pic)->getJson(route('notifikasi.ringkas'))->assertOk()->assertJson(['belum_dibaca' => 1]);
    }
}
