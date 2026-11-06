<?php

namespace Database\Factories;

use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Karyawan> */
class KaryawanFactory extends Factory
{
    protected $model = Karyawan::class;

    public function definition(): array
    {
        return [
            'nik' => 'EMP-'.fake()->unique()->numerify('####-###'),
            'nama' => fake()->name(),
            'email' => fake()->unique()->userName().'@primasurface.test',
            'password' => 'Password123!',
            'peran' => 'karyawan',
            'jenis' => 'tetap',
            'jabatan' => 'Operator Produksi',
            'departemen' => 'Produksi',
            'aktif' => true,
        ];
    }

    public function pic(): static
    {
        return $this->state(['peran' => 'pic', 'jabatan' => 'Supervisor Produksi']);
    }

    public function hr(): static
    {
        return $this->state(['peran' => 'hr', 'jabatan' => 'Admin HR', 'departemen' => 'Human Resources']);
    }

    public function bawahan(Karyawan $pic): static
    {
        return $this->state(['id_atasan' => $pic->getKey()]);
    }
}
