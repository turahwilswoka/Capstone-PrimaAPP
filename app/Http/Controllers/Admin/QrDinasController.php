<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Http\Requests\TerbitkanQrRequest;
use App\Models\Karyawan;
use App\Models\PengajuanDinas;
use App\Models\QrDinas;
use App\Services\QrDinasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QrDinasController extends Controller
{
    public function index(Request $request, QrDinasService $layanan): View
    {
        $pengguna = $request->user();
        $terpilih = $this->terpilih($request);

        return view('admin.qr.index', [
            'siapDiterbitkan' => $this->dinasSiapQr($pengguna),
            'daftar' => QrDinas::query()->with('karyawan', 'pembuat')
                ->when(! $pengguna->isHr(), fn ($q) => $q->where('id_pembuat', $pengguna->getKey()))
                ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w
                    ->where('tujuan', 'like', "%{$kata}%")
                    ->orWhere('kode', 'like', "%{$kata}%")
                    ->orWhereHas('karyawan', fn ($k) => $k->where('nama', 'like', "%{$kata}%"))))
                ->orderByDesc('kode')->paginate(15)->withQueryString(),
            'terpilih' => $terpilih,
            // QR yang sudah dicabut atau kedaluwarsa tidak lagi ditampilkan sebagai gambar yang bisa dipakai.
            'svg' => $terpilih?->statusTurunan()->dapatDicabut() ? $layanan->svgUntuk($terpilih) : null,
        ]);
    }

    public function store(TerbitkanQrRequest $request, QrDinasService $layanan): RedirectResponse
    {
        $hasil = $layanan->terbitkan($request->user(), $request->dinas());
        $dinas = $request->dinas();

        $tujuan = $request->input('asal') === 'dinas'
            ? redirect()->route('admin.dinas.show', $dinas)
            : redirect()->route('admin.qr.index', ['qr' => $hasil['qr']->getKey()]);

        return $tujuan->with('toast', 'QR dinas berhasil diterbitkan dan karyawan sudah diberi tahu.');
    }

    public function kirim(QrDinas $qr, QrDinasService $layanan): JsonResponse
    {
        $this->authorize('kelola', $qr);
        abort_unless($qr->statusTurunan()->dapatDicabut(), 403);
        $qr->load('karyawan');
        $layanan->beritahuKaryawan($qr, $qr->karyawan);

        return response()->json(['pesan' => 'Pemberitahuan terkirim ke '.$qr->karyawan->nama.'.']);
    }

    public function cabut(QrDinas $qr, QrDinasService $layanan): RedirectResponse
    {
        $this->authorize('kelola', $qr);
        abort_unless($qr->statusTurunan()->dapatDicabut(), 403);
        $layanan->cabut($qr);

        return back()->with('toast', "QR {$qr->kode} dicabut.");
    }

    private function terpilih(Request $request): ?QrDinas
    {
        $id = $request->query('qr');
        if (! $id) {
            return null;
        }

        $qr = QrDinas::query()->with('karyawan', 'pembuat', 'dinas')->findOrFail($id);
        abort_unless(Gate::allows('kelola', $qr), 403);

        return $qr;
    }

    /** Dinas luar disetujui yang belum punya QR aktif, untuk karyawan yang boleh diurus pengguna ini. */
    private function dinasSiapQr(Karyawan $pengguna)
    {
        return PengajuanDinas::query()->with('karyawan')
            ->where('status', StatusPengajuan::Disetujui)
            ->whereDate('tgl_selesai', '>=', today()->toDateString())
            ->whereDoesntHave('qr', fn ($q) => $q->where('status', 'aktif'))
            ->whereHas('karyawan', fn ($k) => $k->where('aktif', true)
                ->when($pengguna->isHr(), fn ($q) => $q->where('peran', 'pic'), fn ($q) => $q->where('id_atasan', $pengguna->getKey())))
            ->orderBy('tgl_mulai')->orderBy('no_pengajuan')->get();
    }
}
