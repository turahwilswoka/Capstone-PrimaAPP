<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiAdminController extends Controller
{
    public function __invoke(Request $request): View
    {
        $data = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d'], 'id_karyawan' => ['nullable', 'integer']]);
        $tanggal = Carbon::parse($data['tanggal'] ?? today()->toDateString());
        $terlihat = Karyawan::query()->aktif()->terlihatOleh($request->user())->orderBy('nama');

        $daftar = $terlihat->clone()
            ->when($data['id_karyawan'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->with(['presensi' => fn ($q) => $q->whereDate('tanggal', $tanggal->toDateString())->with('lokasi', 'qr')])
            ->paginate(15)->withQueryString();

        return view('admin.presensi', [
            'daftar' => $daftar,
            'tanggal' => $tanggal,
            'pilihanKaryawan' => $terlihat->get(['id_karyawan', 'nama']),
            'hadir' => Presensi::query()->where('jenis', 'masuk')->whereDate('tanggal', $tanggal->toDateString())
                ->whereIn('id_karyawan', $terlihat->clone()->select('id_karyawan'))->count(),
        ]);
    }
}
