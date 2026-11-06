<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanDadakanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'no_po' => ['required', Rule::in(config('presensi.daftar_po'))],
            'id_lokasi' => ['required', Rule::exists('lokasi_kerja', 'id_lokasi')->where('aktif', true)],
            'alasan_mendesak' => ['required', 'string', 'max:1000'],
            'uraian' => ['required', 'string', 'max:2000'],
            'jadwal' => ['required', 'array', 'size:1'],
            'jadwal.*.tanggal' => ['required', 'date_format:Y-m-d', 'date_equals:today'],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i', 'after:jadwal.*.jam_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan_mendesak.required' => 'Alasan mendesak wajib diisi.',
            'uraian.required' => 'Uraian tugas wajib diisi.',
            'jadwal.size' => 'Lembur dadakan harus tepat 1 jadwal.',
            'jadwal.*.tanggal.date_equals' => 'Tanggal lembur dadakan harus hari ini.',
            'jadwal.*.jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jadwal.*.jam_mulai.date_format' => 'Jam mulai harus berformat JJ:MM.',
            'jadwal.*.jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jadwal.*.jam_selesai.date_format' => 'Jam selesai harus berformat JJ:MM.',
            'jadwal.*.jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }

    public function attributes(): array
    {
        return ['no_po' => 'No PO', 'id_lokasi' => 'lokasi kerja'];
    }
}
