<?php

namespace App\Http\Requests;

use App\Enums\JenisTujuan;
use App\Models\Karyawan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        $karyawan = Karyawan::find($this->integer('id_karyawan'));

        return ! $karyawan || Gate::allows('buat-qr-untuk', $karyawan);
    }

    public function rules(): array
    {
        return [
            'id_karyawan' => ['required', Rule::exists('karyawan', 'id_karyawan')->where('aktif', true)],
            'jenis_tujuan' => ['required', Rule::enum(JenisTujuan::class)],
            'tujuan' => ['required', 'string', 'max:255'],
            'keperluan' => ['required', 'string', 'max:255'],
            'berlaku_mulai' => ['required', 'date_format:Y-m-d'],
            'berlaku_sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:berlaku_mulai', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return ['berlaku_sampai.after_or_equal' => 'Berlaku sampai tidak boleh sebelum berlaku mulai atau sebelum hari ini.'];
    }

    public function attributes(): array
    {
        return ['id_karyawan' => 'karyawan', 'jenis_tujuan' => 'jenis tujuan', 'berlaku_mulai' => 'berlaku mulai', 'berlaku_sampai' => 'berlaku sampai'];
    }
}
