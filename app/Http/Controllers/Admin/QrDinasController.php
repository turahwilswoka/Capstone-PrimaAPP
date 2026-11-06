<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanQrRequest;
use App\Models\QrDinas;
use App\Services\NotifikasiService;
use App\Services\QrDinasService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QrDinasController extends Controller
{
    public function index(Request $request): View
    {
        $pic = $request->user();

        return view('admin.qr.index', [
            'bawahan' => $pic->bawahan()->aktif()->orderBy('nama')->get(),
            'daftar' => QrDinas::query()->where('id_pembuat', $pic->getKey())->with('karyawan')
                ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w
                    ->where('tujuan', 'like', "%{$kata}%")
                    ->orWhereHas('karyawan', fn ($k) => $k->where('nama', 'like', "%{$kata}%"))))
                ->orderByDesc('kode')->paginate(15)->withQueryString(),
            'baru' => $this->qrBaru($request),
        ]);
    }

    public function store(SimpanQrRequest $request, QrDinasService $layanan): RedirectResponse
    {
        $hasil = $layanan->buat($request->user(), $request->validated());

        // Flash satu kali: token tidak disimpan, sehingga QR hanya dapat ditampilkan tepat setelah dibuat.
        return redirect()->route('admin.qr.index')
            ->with('qr_baru', ['id' => $hasil['qr']->getKey(), 'svg' => $layanan->svg($hasil['token'])])
            ->with('toast', 'QR dinas berhasil dibuat.');
    }

    public function kirim(QrDinas $qr, NotifikasiService $notifikasi): JsonResponse
    {
        $this->authorize('kelola', $qr);
        $qr->load('karyawan');

        $notifikasi->kirim($qr->karyawan, 'qr_dinas', 'QR dinas luar untuk Anda',
            'Tujuan '.$qr->tujuanLengkap().', periode '.Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai).'. Minta QR ke atasan Anda.',
            route('m.presensi.index', [], false), $qr->getKey());

        return response()->json(['pesan' => 'Pemberitahuan terkirim ke '.$qr->karyawan->nama.'.']);
    }

    public function cabut(QrDinas $qr, QrDinasService $layanan): RedirectResponse
    {
        $this->authorize('kelola', $qr);
        abort_unless($qr->statusTurunan()->dapatDicabut(), 403);
        $layanan->cabut($qr);

        return back()->with('toast', "QR {$qr->kode} dicabut.");
    }

    private function qrBaru(Request $request): ?array
    {
        $flash = $request->session()->get('qr_baru');
        $qr = $flash ? QrDinas::with('karyawan', 'pembuat')->find($flash['id']) : null;

        return $qr ? ['qr' => $qr, 'svg' => $flash['svg']] : null;
    }
}
