<?php

namespace App\Http\Requests;

use App\Enums\JenisHari;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanLemburRequest extends FormRequest
{
    public function kirim(): bool
    {
        return $this->input('aksi') !== 'draf';
    }

    /** Draf boleh belum lengkap: baris jadwal yang masih kosong tidak dianggap galat. */
    protected function prepareForValidation(): void
    {
        if (! $this->kirim() && is_array($this->input('jadwal'))) {
            $terisi = array_values(array_filter($this->input('jadwal'), fn ($b) => filled($b['tanggal'] ?? null)));
            $this->merge(['jadwal' => $terisi ?: null]);
        }
    }

    public function rules(): array
    {
        $wajib = $this->kirim() ? 'required' : 'nullable';

        return [
            'aksi' => ['nullable', Rule::in(['draf', 'kirim'])],
            'no_po' => ['required', Rule::in(config('presensi.daftar_po'))],
            'id_lokasi' => ['required', Rule::exists('lokasi_kerja', 'id_lokasi')->where('aktif', true)],
            'jenis_hari' => ['required', Rule::enum(JenisHari::class)],
            'uraian' => [$wajib, 'string', 'max:2000'],
            'jadwal' => [$wajib, 'array', 'min:1', 'max:8'],
            'jadwal.*.tanggal' => ['required', 'date_format:Y-m-d'],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i', 'after:jadwal.*.jam_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'jadwal.required' => 'Tambahkan minimal 1 jadwal lembur.',
            'jadwal.min' => 'Tambahkan minimal 1 jadwal lembur.',
            'jadwal.max' => 'Jadwal lembur maksimal 8 baris.',
            'jadwal.*.tanggal.required' => 'Tanggal wajib diisi.',
            'jadwal.*.tanggal.date_format' => 'Tanggal tidak valid.',
            'jadwal.*.jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jadwal.*.jam_mulai.date_format' => 'Jam mulai harus berformat JJ:MM.',
            'jadwal.*.jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jadwal.*.jam_selesai.date_format' => 'Jam selesai harus berformat JJ:MM.',
            'jadwal.*.jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }

    public function attributes(): array
    {
        return ['no_po' => 'No PO', 'id_lokasi' => 'lokasi kerja', 'jenis_hari' => 'jenis hari', 'uraian' => 'uraian tugas'];
    }
}
