<?php

namespace App\Http\Requests;

use App\Enums\JenisPresensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KirimPresensiRequest extends FormRequest
{
    public function rules(): array
    {
        $dinas = $this->input('mode') === 'dinas';

        return [
            'mode' => ['nullable', Rule::in(['biasa', 'dinas'])],
            'jenis' => ['required', Rule::enum(JenisPresensi::class)],
            'lat' => [$dinas ? 'nullable' : 'required', 'numeric', 'between:-90,90'],
            'lng' => [$dinas ? 'nullable' : 'required', 'numeric', 'between:-180,180'],
            'foto' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return ['lat.required' => 'Lokasi perangkat tidak terbaca.', 'lng.required' => 'Lokasi perangkat tidak terbaca.', 'foto.required' => 'Foto wajah tidak terkirim.'];
    }
}
