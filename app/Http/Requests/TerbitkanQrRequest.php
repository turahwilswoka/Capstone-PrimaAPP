<?php

namespace App\Http\Requests;

use App\Models\PengajuanDinas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class TerbitkanQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        $dinas = PengajuanDinas::query()->find($this->integer('id_dinas'));

        return ! $dinas || Gate::allows('terbitkanQr', $dinas);
    }

    public function rules(): array
    {
        return [
            'id_dinas' => ['required', 'exists:pengajuan_dinas,id_dinas'],
            'asal' => ['nullable', 'in:dinas,qr'],
        ];
    }

    public function messages(): array
    {
        return ['id_dinas.required' => 'Pilih dinas luar yang sudah disetujui.', 'id_dinas.exists' => 'Dinas luar yang dipilih tidak ditemukan.'];
    }

    public function dinas(): PengajuanDinas
    {
        return PengajuanDinas::query()->findOrFail($this->integer('id_dinas'));
    }
}
