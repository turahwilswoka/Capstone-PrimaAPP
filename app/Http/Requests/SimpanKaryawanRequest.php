<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanKaryawanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $target = $this->route('karyawan');

        if ($target?->isHr()) {
            // Akun HR tunggal: peran tidak pernah berganti dan formulir tidak mengirimnya.
            $this->merge(['peran' => 'hr', 'id_atasan' => null]);
        } elseif (in_array($this->input('peran'), ['pic', 'hr'], true)) {
            // Atasan PIC adalah HR, jadi PIC tidak punya atasan PIC.
            $this->merge(['id_atasan' => null]);
        }

        if ($this->input('peran') !== 'pic') {
            $this->merge(['anggota' => []]);
        }
    }

    public function rules(): array
    {
        $target = $this->route('karyawan');
        $id = $target?->getKey();

        return [
            'nik' => ['required', 'string', 'max:30', Rule::unique('karyawan', 'nik')->ignore($id, 'id_karyawan')],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('karyawan', 'email')->ignore($id, 'id_karyawan')],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
            'peran' => ['required', Rule::in($target?->isHr() ? ['hr'] : ['karyawan', 'pic'])],
            'jenis' => ['required', Rule::in(['tetap', 'kontrak', 'harian'])],
            'jabatan' => ['required', 'string', 'max:255'],
            'departemen' => ['required', 'string', 'max:255'],
            'id_atasan' => ['nullable', Rule::exists('karyawan', 'id_karyawan')->where('peran', 'pic')->where('aktif', true), Rule::notIn(array_filter([$id]))],
            'anggota' => ['nullable', 'array'],
            'anggota.*' => ['integer', Rule::exists('karyawan', 'id_karyawan')->where('peran', 'karyawan')->where('aktif', true)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $target = $this->route('karyawan');

            if ($target?->isPic() && $this->input('peran') === 'karyawan' && $target->bawahan()->aktif()->exists()) {
                $validator->errors()->add('peran', 'PIC ini masih punya anggota tim aktif. Pindahkan anggotanya ke PIC lain dulu sebelum mengubah perannya.');
            }
        }];
    }

    public function messages(): array
    {
        return ['peran.in' => 'Akun HR hanya satu dan tidak dapat dibuat dari aplikasi. Pilih Karyawan atau PIC.'];
    }

    public function attributes(): array
    {
        return ['nik' => 'NIK', 'password' => 'kata sandi awal', 'jenis' => 'jenis karyawan', 'id_atasan' => 'atasan', 'anggota' => 'anggota tim', 'anggota.*' => 'anggota tim'];
    }
}
