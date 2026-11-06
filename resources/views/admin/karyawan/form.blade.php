@php
    use App\Enums\Peran;
    $ubah = $karyawan->exists;
    $judul = $ubah ? 'Ubah Karyawan' : 'Tambah Karyawan';
@endphp

<x-layout.admin :judul="$judul" :cari-di="route('admin.karyawan.index')" cari-petunjuk="Cari nama atau NIK">
    <x-admin.remah induk="Data Karyawan" :induk-url="route('admin.karyawan.index')" :ini="$judul" />
    <h1 class="mb-4 text-[28px] leading-9 font-bold">{{ $judul }}</h1>

    <form method="post" action="{{ $ubah ? route('admin.karyawan.update', $karyawan) : route('admin.karyawan.store') }}" class="kartu max-w-[760px] space-y-4 p-5">
        @csrf
        @if ($ubah) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input label="NIK" name="nik" :wajib="true" :nilai="$karyawan->nik" required />
            <x-ui.input label="Nama" name="nama" :wajib="true" :nilai="$karyawan->nama" required />
            <x-ui.input label="Email" name="email" type="email" :wajib="true" :nilai="$karyawan->email" required />
            <x-ui.input :label="$ubah ? 'Kata sandi baru' : 'Kata sandi awal'" name="password" type="password" :wajib="! $ubah" autocomplete="new-password" :petunjuk="$ubah ? 'Kosongkan bila tidak diganti. Minimal 8 karakter.' : 'Minimal 8 karakter.'" />
            <x-ui.select label="Peran" name="peran" :wajib="true" :nilai="$karyawan->peran?->value ?? 'karyawan'" :pilihan="collect(Peran::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])" />
            <x-ui.select label="Jenis karyawan" name="jenis" :wajib="true" :nilai="$karyawan->jenis ?? 'tetap'" :pilihan="['tetap' => 'Tetap', 'kontrak' => 'Kontrak', 'harian' => 'Harian']" />
            <x-ui.input label="Jabatan" name="jabatan" :wajib="true" :nilai="$karyawan->jabatan" required />
            <x-ui.input label="Departemen" name="departemen" :wajib="true" :nilai="$karyawan->departemen" required />
            <x-ui.select label="Atasan (PIC)" name="id_atasan" kosong="Tanpa atasan" :nilai="$karyawan->id_atasan" :pilihan="$atasan->pluck('nama', 'id_karyawan')" />
        </div>
        <div class="flex justify-end gap-2">
            <x-ui.button varian="sekunder" :href="route('admin.karyawan.index')">Batal</x-ui.button>
            <x-ui.button type="submit">Simpan</x-ui.button>
        </div>
    </form>
</x-layout.admin>
