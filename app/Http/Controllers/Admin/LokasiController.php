<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LokasiRequest;
use App\Models\LokasiKerja;
use Illuminate\Http\RedirectResponse;

class LokasiController extends Controller
{
    public function store(LokasiRequest $request): RedirectResponse
    {
        LokasiKerja::create([...$request->validated(), 'aktif' => true]);

        return back()->with('toast', 'Lokasi kerja ditambahkan.');
    }

    public function update(LokasiRequest $request, LokasiKerja $lokasi): RedirectResponse
    {
        $lokasi->update([...$request->validated(), 'aktif' => $request->boolean('aktif')]);

        return back()->with('toast', 'Lokasi kerja diperbarui.');
    }
}
