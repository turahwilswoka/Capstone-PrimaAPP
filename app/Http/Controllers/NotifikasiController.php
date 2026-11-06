<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = $request->user()->notifikasi()->latest('id_notifikasi')->paginate(15);

        return view('notifikasi.index', compact('daftar'));
    }

    public function ringkas(Request $request, NotifikasiService $layanan): JsonResponse
    {
        return response()->json(['belum_dibaca' => $layanan->jumlahBelumDibaca($request->user())]);
    }

    public function baca(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->id_penerima === $request->user()->getKey(), 403);
        $notifikasi->update(['dibaca' => true]);

        return $notifikasi->tautan ? redirect($notifikasi->tautan) : back();
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->notifikasi()->where('dibaca', false)->update(['dibaca' => true]);

        return back()->with('toast', 'Semua notifikasi ditandai dibaca.');
    }
}
