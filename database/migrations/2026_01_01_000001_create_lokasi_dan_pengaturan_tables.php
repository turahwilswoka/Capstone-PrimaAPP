<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi_kerja', function (Blueprint $table) {
            $table->id('id_lokasi');
            $table->string('nama');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_m')->default(25);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci')->primary();
            $table->string('nilai');
        });

        // Nilai awal ada di migrasi, bukan seeder, karena aplikasi membutuhkannya di semua lingkungan.
        DB::table('pengaturan')->insert([
            ['kunci' => 'toleransi_menit', 'nilai' => '0'],
            ['kunci' => 'alur_persetujuan', 'nilai' => 'pic_hr'],
            ['kunci' => 'face_sim', 'nilai' => 'berhasil'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('lokasi_kerja');
    }
};
