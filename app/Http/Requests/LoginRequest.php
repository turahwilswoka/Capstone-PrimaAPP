<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAKS_PERCOBAAN = 5;

    public function rules(): array
    {
        return ['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']];
    }

    public function attributes(): array
    {
        return ['login' => 'NIK atau email', 'password' => 'kata sandi'];
    }

    public function masuk(): void
    {
        $kunci = Str::lower((string) $this->input('login')).'|'.$this->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            throw ValidationException::withMessages([
                'login' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        $kolom = filter_var($this->input('login'), FILTER_VALIDATE_EMAIL) ? 'email' : 'nik';
        $kredensial = [$kolom => $this->input('login'), 'password' => $this->input('password'), 'aktif' => true];

        if (! Auth::attempt($kredensial, $this->boolean('ingat'))) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['login' => 'NIK/email atau kata sandi salah.']);
        }

        RateLimiter::clear($kunci);
    }
}
