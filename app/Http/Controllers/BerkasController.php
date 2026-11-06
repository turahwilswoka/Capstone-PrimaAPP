<?php

namespace App\Http\Controllers;

use App\Models\BuktiIzin;
use App\Models\Presensi;
use App\Services\SecureFile;
use finfo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

class BerkasController extends Controller
{
    public function __construct(private SecureFile $berkas) {}

    public function bukti(Request $request, BuktiIzin $bukti): Response
    {
        $bukti->load('izin.karyawan');
        $this->authorize('lihat', $bukti->izin);

        // Nama asli bisa mengandung huruf non-ASCII; fallback ASCII mencegah header tidak sah.
        $cadangan = preg_replace('/[^A-Za-z0-9._-]/', '_', Str::ascii($bukti->nama_berkas)) ?: 'bukti';
        $disposisi = HeaderUtils::makeDisposition($request->boolean('unduh') ? 'attachment' : 'inline', $bukti->nama_berkas, $cadangan);

        return $this->sajikan($this->berkas->baca($bukti->path_berkas), $bukti->tipe_berkas, $disposisi);
    }

    public function foto(Presensi $presensi): Response
    {
        $presensi->load('karyawan');
        $this->authorize('lihatFoto', $presensi);
        $isi = $this->berkas->baca($presensi->path_foto);

        return $this->sajikan($isi, (new finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: 'image/jpeg', 'inline');
    }

    private function sajikan(string $isi, string $tipe, string $disposisi): Response
    {
        return response($isi, 200, [
            'Content-Type' => $tipe,
            'Content-Disposition' => $disposisi,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
