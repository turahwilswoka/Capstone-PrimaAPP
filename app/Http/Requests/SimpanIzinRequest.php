<?php

namespace App\Http\Requests;

use App\Enums\JenisIzin;
use App\Models\PengajuanIzin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanIzinRequest extends FormRequest
{
    public const MAKS_BUKTI = 5;

    public bool $berkasDipotong = false;

    public function kirim(): bool
    {
        return $this->input('aksi') !== 'draf';
    }

    /** BR-09: kelebihan berkas bukan galat; ambil yang pertama dan beri tahu pengguna. */
    protected function prepareForValidation(): void
    {
        $unggahan = $this->file('bukti', []);
        $sisa = max(0, self::MAKS_BUKTI - $this->jumlahBuktiTersimpan());

        if (is_array($unggahan) && count($unggahan) > $sisa) {
            $this->files->set('bukti', array_slice($unggahan, 0, $sisa));
            // file() menyimpan hasil konversi; tanpa ini validasi dan controller tetap melihat daftar lama.
            $this->convertedFiles = null;
            $this->berkasDipotong = true;
        }
    }

    public function rules(): array
    {
        $wajib = $this->kirim() ? 'required' : 'nullable';

        return [
            'aksi' => ['nullable', Rule::in(['draf', 'kirim'])],
            'jenis' => ['required', Rule::enum(JenisIzin::class)],
            'tgl_mulai' => [$wajib, 'date_format:Y-m-d'],
            'tgl_selesai' => [$wajib, 'date_format:Y-m-d', 'after_or_equal:tgl_mulai'],
            'alasan' => [$wajib, 'string', 'max:1000'],
            'bukti' => ['nullable', 'array'],
            'bukti.*' => ['file', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:5120'],
            'hapus_bukti' => ['nullable', 'array'],
            'hapus_bukti.*' => ['integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $jumlah = $this->jumlahBuktiTersimpan() + count($this->file('bukti', []));

            if ($this->kirim() && $jumlah < 1) {
                $validator->errors()->add('bukti', 'Lampirkan minimal 1 bukti.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required' => 'Alasan wajib diisi.',
            'bukti.*.mimetypes' => 'Berkas harus berupa PDF, JPG, atau PNG.',
            'bukti.*.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }

    private function jumlahBuktiTersimpan(): int
    {
        $izin = $this->route('izin');

        return $izin instanceof PengajuanIzin
            ? $izin->bukti()->whereKeyNot($this->input('hapus_bukti', []))->count()
            : 0;
    }
}
