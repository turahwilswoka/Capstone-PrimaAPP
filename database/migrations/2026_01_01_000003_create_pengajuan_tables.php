<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUS = ['draf', 'menunggu_pic', 'menunggu_hr', 'disetujui', 'ditolak', 'dikembalikan'];

    public function up(): void
    {
        Schema::create('pengajuan_lembur', function (Blueprint $table) {
            $table->id('id_lembur');
            $table->string('no_pengajuan', 20)->unique();
            $table->foreignId('id_karyawan')->constrained('karyawan', 'id_karyawan');
            $table->string('no_po', 30);
            $table->foreignId('id_lokasi')->constrained('lokasi_kerja', 'id_lokasi');
            $table->enum('jenis_hari', ['hari_kerja', 'hari_libur']);
            $table->text('uraian')->nullable();
            $table->boolean('is_dadakan')->default(false);
            $table->text('alasan_mendesak')->nullable();
            $table->enum('status', self::STATUS)->default('draf')->index();
            $table->dateTime('diajukan_pada')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('jadwal_lembur', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->foreignId('id_lembur')->constrained('pengajuan_lembur', 'id_lembur')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });

        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id('id_izin');
            $table->string('no_pengajuan', 20)->unique();
            $table->foreignId('id_karyawan')->constrained('karyawan', 'id_karyawan');
            $table->enum('jenis', ['izin', 'sakit', 'cuti']);
            // Boleh kosong hanya selama draf; pengiriman memvalidasi kelengkapannya.
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->text('alasan')->nullable();
            $table->enum('status', self::STATUS)->default('draf')->index();
            $table->dateTime('diajukan_pada')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('bukti_izin', function (Blueprint $table) {
            $table->id('id_bukti');
            $table->foreignId('id_izin')->constrained('pengajuan_izin', 'id_izin')->cascadeOnDelete();
            $table->string('nama_berkas');
            $table->string('tipe_berkas', 100);
            $table->unsignedInteger('ukuran_kb');
            $table->string('path_berkas');
        });

        Schema::create('riwayat_persetujuan', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_lembur')->nullable()->constrained('pengajuan_lembur', 'id_lembur');
            $table->foreignId('id_izin')->nullable()->constrained('pengajuan_izin', 'id_izin');
            $table->foreignId('id_pelaku')->nullable()->constrained('karyawan', 'id_karyawan');
            $table->enum('tahap', ['karyawan', 'pic', 'hr', 'sistem']);
            $table->enum('keputusan', ['diajukan', 'dikirim_ulang', 'disetujui', 'ditolak', 'dikembalikan', 'diketahui', 'notifikasi_terkirim']);
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->foreignId('id_penerima')->constrained('karyawan', 'id_karyawan');
            $table->string('jenis', 40);
            $table->unsignedBigInteger('id_referensi')->nullable();
            $table->string('judul');
            $table->string('isi');
            $table->string('tautan')->nullable();
            $table->boolean('dibaca')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['id_penerima', 'dibaca']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('riwayat_persetujuan');
        Schema::dropIfExists('bukti_izin');
        Schema::dropIfExists('pengajuan_izin');
        Schema::dropIfExists('jadwal_lembur');
        Schema::dropIfExists('pengajuan_lembur');
    }
};
