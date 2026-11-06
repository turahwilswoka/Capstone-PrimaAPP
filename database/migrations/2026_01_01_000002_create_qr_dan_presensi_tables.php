<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_dinas', function (Blueprint $table) {
            $table->id('id_qr');
            $table->string('kode', 20)->unique();
            $table->foreignId('id_karyawan')->constrained('karyawan', 'id_karyawan');
            $table->foreignId('id_pembuat')->constrained('karyawan', 'id_karyawan');
            $table->enum('jenis_tujuan', ['luar_kota', 'luar_negeri']);
            $table->string('tujuan');
            $table->string('keperluan');
            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai');
            $table->string('token_hash', 64)->unique();
            $table->enum('status', ['aktif', 'dicabut'])->default('aktif');
            $table->timestamp('dicabut_pada')->nullable();
            $table->index(['id_karyawan', 'berlaku_mulai', 'berlaku_sampai']);
        });

        Schema::create('presensi', function (Blueprint $table) {
            $table->id('id_presensi');
            $table->foreignId('id_karyawan')->constrained('karyawan', 'id_karyawan');
            $table->foreignId('id_lokasi')->nullable()->constrained('lokasi_kerja', 'id_lokasi')->nullOnDelete();
            $table->foreignId('id_qr')->nullable()->constrained('qr_dinas', 'id_qr')->nullOnDelete();
            $table->date('tanggal')->index();
            $table->dateTime('waktu');
            $table->enum('jenis', ['masuk', 'pulang']);
            $table->enum('metode', ['gps', 'qr_dinas']);
            // Presensi dinas luar tidak memakai koordinat perangkat, sehingga boleh kosong.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('jarak_m', 10, 2)->nullable();
            $table->string('path_foto');
            $table->enum('hasil_wajah', ['berhasil'])->default('berhasil');
            $table->boolean('terlambat')->default(false);
            $table->unique(['id_karyawan', 'tanggal', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('qr_dinas');
    }
};
