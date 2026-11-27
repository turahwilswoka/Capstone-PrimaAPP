<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_dinas', function (Blueprint $table) {
            $table->id('id_dinas');
            $table->string('no_pengajuan', 20)->unique();
            // Karyawan yang berangkat, dan atasan langsungnya (PIC, atau HR bila yang berangkat adalah PIC) yang mengajukan.
            $table->foreignId('id_karyawan')->constrained('karyawan', 'id_karyawan');
            $table->foreignId('id_pengaju')->constrained('karyawan', 'id_karyawan');
            $table->enum('jenis_tujuan', ['luar_kota', 'luar_negeri']);
            $table->string('tujuan');
            $table->string('keperluan');
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->enum('status', ['draf', 'menunggu_pic', 'menunggu_hr', 'disetujui', 'ditolak', 'dikembalikan'])->default('draf')->index();
            $table->dateTime('diajukan_pada')->nullable()->index();
            $table->timestamps();
            $table->index(['id_karyawan', 'tgl_mulai', 'tgl_selesai']);
        });

        Schema::table('qr_dinas', function (Blueprint $table) {
            // Nullable: QR lama (sebelum ada persetujuan dinas) tetap berlaku sampai periodenya habis.
            $table->foreignId('id_dinas')->nullable()->constrained('pengajuan_dinas', 'id_dinas');
            // Token dienkripsi agar karyawan dapat mengunduh ulang QR-nya; pencarian tetap lewat token_hash.
            $table->text('token_terenkripsi')->nullable();
        });

        Schema::table('riwayat_persetujuan', function (Blueprint $table) {
            $table->foreignId('id_dinas')->nullable()->constrained('pengajuan_dinas', 'id_dinas');
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_persetujuan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_dinas');
        });

        Schema::table('qr_dinas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_dinas');
            $table->dropColumn('token_terenkripsi');
        });

        Schema::dropIfExists('pengajuan_dinas');
    }
};
