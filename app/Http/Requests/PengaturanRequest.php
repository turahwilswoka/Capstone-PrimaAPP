<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengaturanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:240'],
            'alur_persetujuan' => ['required', Rule::in(['pic_hr', 'hr_saja'])],
            'face_sim' => ['required', Rule::in(['berhasil', 'gagal', 'acak'])],
        ];
    }

    public function attributes(): array
    {
        return ['toleransi_menit' => 'toleransi terlambat', 'alur_persetujuan' => 'alur persetujuan', 'face_sim' => 'mode simulasi wajah'];
    }
}
