<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GantiSandiRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'sandi_lama' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return ['sandi_lama' => 'kata sandi lama', 'password' => 'kata sandi baru'];
    }
}
