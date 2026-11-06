<?php

namespace App\Http\Requests;

use App\Enums\AksiKeputusan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PutuskanRequest extends FormRequest
{
    public function aksi(): AksiKeputusan
    {
        return AksiKeputusan::from($this->input('aksi'));
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', Rule::enum(AksiKeputusan::class)],
            'catatan' => ['required_unless:aksi,setujui', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['catatan.required_unless' => AksiKeputusan::tryFrom((string) $this->input('aksi'))?->pesanCatatanKosong() ?? 'Catatan wajib diisi.'];
    }
}
