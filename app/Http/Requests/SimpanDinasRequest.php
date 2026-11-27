<?php

namespace App\Http\Requests;

use App\Enums\JenisTujuan;
use App\Models\Karyawan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanDinasRequest extends FormRequest
{
    /** PIC hanya untuk anggota timnya; HR hanya untuk PIC. Karyawan yang tidak dikenal ditangani validasi exists. */
    public function authorize(): bool
    {
        $karyawan = Karyawan::query()->find($this->integer('id_karyawan'));

        return ! $karyawan || $this->user()->penanggungDinasDari($karyawan);
    }

    public function rules(): array
    {
        return [
            'id_karyawan' => ['required', Rule::exists('karyawan', 'id_karyawan')->where('aktif', true)],
            'jenis_tujuan' => ['required', Rule::enum(JenisTujuan::class)],
            'tujuan' => ['required', 'string', 'max:255'],
            'keperluan' => ['required', 'string', 'max:255'],
            // Perusahaan harus tahu lebih dulu: dinas yang sudah berjalan tidak diterima.
            'tgl_mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'tgl_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tgl_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'tgl_mulai.after_or_equal' => 'Dinas luar harus diajukan sebelum berangkat: tanggal mulai tidak boleh sebelum hari ini.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }

    public function attributes(): array
    {
        return ['id_karyawan' => 'karyawan', 'jenis_tujuan' => 'jenis tujuan', 'tgl_mulai' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai'];
    }
}
