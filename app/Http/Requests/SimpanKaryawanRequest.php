<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanKaryawanRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('karyawan')?->getKey();

        return [
            'nik' => ['required', 'string', 'max:30', Rule::unique('karyawan', 'nik')->ignore($id, 'id_karyawan')],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('karyawan', 'email')->ignore($id, 'id_karyawan')],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
            'peran' => ['required', Rule::enum(Peran::class)],
            'jenis' => ['required', Rule::in(['tetap', 'kontrak', 'harian'])],
            'jabatan' => ['required', 'string', 'max:255'],
            'departemen' => ['required', 'string', 'max:255'],
            'id_atasan' => ['nullable', Rule::exists('karyawan', 'id_karyawan')->where('peran', 'pic')->where('aktif', true), Rule::notIn(array_filter([$id]))],
        ];
    }

    public function attributes(): array
    {
        return ['nik' => 'NIK', 'password' => 'kata sandi awal', 'jenis' => 'jenis karyawan', 'id_atasan' => 'atasan'];
    }
}
