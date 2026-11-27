<?php

namespace App\Models\Contracts;

use App\Enums\AksiKeputusan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pengajuan yang berjalan lewat mesin status AlurPersetujuan: lembur, izin, dan dinas luar. */
interface Pengajuan
{
    public function riwayat(): HasMany;

    public function isDadakan(): bool;

    /** Kata benda untuk judul notifikasi, mis. "lembur". */
    public function labelJenis(): string;

    /** Yang berhak mengubah dan mengirim ulang pengajuan ini. */
    public function idPemilik(): int;

    public function pemilik(): Karyawan;

    /** Memuat relasi yang dibutuhkan mesin status agar tidak ada lazy loading. */
    public function muatRelasiAlur(): void;

    /** Tahap yang dicatat di riwayat saat pengajuan dikirim: karyawan, pic, atau hr. */
    public function tahapPengaju(Karyawan $aktor): string;

    /** Bila benar, pengajuan tidak lewat PIC walau alur standar Karyawan, PIC, HR. */
    public function selaluKeHr(): bool;

    public function kalimatPengajuan(): string;

    /** @return list<Karyawan> Pihak lain (selain pemilik) yang perlu tahu hasil keputusan. */
    public function penerimaTambahan(AksiKeputusan $aksi): array;

    public function tautanAdmin(): string;

    public function tautanPemilik(): string;
}
