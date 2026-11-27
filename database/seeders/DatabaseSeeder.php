<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Data contoh hanya untuk lingkungan lokal. Seeder dilewati.');

            return;
        }

        if (Karyawan::query()->exists()) {
            $this->command?->info('Data sudah ada, seeder tidak menimpa. Pakai migrate:fresh --seed untuk mengulang.');

            return;
        }

        $this->call([
            KaryawanSeeder::class,
            LokasiSeeder::class,
            PresensiSeeder::class,
            DinasLuarSeeder::class,
            LemburSeeder::class,
            IzinSeeder::class,
            NotifikasiSeeder::class,
        ]);
    }
}
