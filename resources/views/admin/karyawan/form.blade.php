@php
    $ubah = $karyawan->exists;
    $akunHr = $karyawan->isHr();
    $judul = $ubah ? 'Ubah Karyawan' : 'Tambah Karyawan';
    $peranAwal = old('peran', $karyawan->peran?->value ?? 'karyawan');
@endphp

<x-layout.admin :judul="$judul" :cari-di="route('admin.karyawan.index')" cari-petunjuk="Cari nama atau NIK">
    <x-admin.remah induk="Data Karyawan" :induk-url="route('admin.karyawan.index')" :ini="$judul" />
    <h1 class="mb-4 text-[28px] leading-9 font-bold">{{ $judul }}</h1>

    <form method="post" action="{{ $ubah ? route('admin.karyawan.update', $karyawan) : route('admin.karyawan.store') }}" class="kartu max-w-[760px] space-y-4 p-5"
          x-data="{ peran: @js($peranAwal) }">
        @csrf
        @if ($ubah) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input label="NIK" name="nik" :wajib="true" :nilai="$karyawan->nik" required />
            <x-ui.input label="Nama" name="nama" :wajib="true" :nilai="$karyawan->nama" required />
            <x-ui.input label="Email" name="email" type="email" :wajib="true" :nilai="$karyawan->email" required />
            <x-ui.input :label="$ubah ? 'Kata sandi baru' : 'Kata sandi awal'" name="password" type="password" :wajib="! $ubah" autocomplete="new-password" :petunjuk="$ubah ? 'Kosongkan bila tidak diganti. Minimal 8 karakter.' : 'Minimal 8 karakter.'" />

            @if ($akunHr)
                <div>
                    <p class="mb-1 text-label font-semibold">Peran</p>
                    <div class="kontrol" aria-disabled="true">Admin HR (akun tunggal)</div>
                    <p class="mt-1 text-caption text-ink-2">Akun HR hanya satu. Perannya tidak dapat diubah dan akunnya tidak dapat dinonaktifkan.</p>
                </div>
            @else
                <x-ui.select label="Peran" name="peran" :wajib="true" :nilai="$peranAwal" x-model="peran"
                    :pilihan="['karyawan' => 'Karyawan', 'pic' => 'PIC']" petunjuk="Akun HR hanya satu dan tidak dapat dibuat dari aplikasi." />
            @endif

            <x-ui.select label="Jenis karyawan" name="jenis" :wajib="true" :nilai="$karyawan->jenis ?? 'tetap'" :pilihan="['tetap' => 'Tetap', 'kontrak' => 'Kontrak', 'harian' => 'Harian']" />
            <x-ui.input label="Jabatan" name="jabatan" :wajib="true" :nilai="$karyawan->jabatan" required />
            <x-ui.input label="Departemen" name="departemen" :wajib="true" :nilai="$karyawan->departemen" required />

            @unless ($akunHr)
                <div x-show="peran === 'karyawan'" x-cloak>
                    <x-ui.select label="Atasan (PIC)" name="id_atasan" kosong="Tanpa atasan" :nilai="$karyawan->id_atasan" :pilihan="$atasan->pluck('nama', 'id_karyawan')" />
                </div>
            @endunless
        </div>

        @unless ($akunHr)
            <section x-show="peran === 'pic'" x-cloak class="rounded-card border border-line bg-page p-4">
                <h2 class="text-h3 !font-bold">Anggota tim</h2>
                <p class="mb-3 text-ink-2">Atasan PIC adalah HR. Pindahkan karyawan ke PIC ini, misalnya saat PIC lama sedang dinas luar, agar PIC ini dapat mengajukan dinas luar dan menerbitkan QR untuk mereka.</p>

                @if ($tim->isNotEmpty())
                    <p class="mb-1 text-label font-semibold">Anggota tim saat ini ({{ $tim->count() }})</p>
                    <p class="mb-3 text-ink-2">{{ $tim->pluck('nama')->join(', ') }}</p>
                @endif

                <fieldset>
                    <legend class="mb-1 text-label font-semibold">Pindahkan ke PIC ini</legend>
                    <div class="grid max-h-[260px] gap-1 overflow-y-auto rounded-ctl border border-line bg-surface p-2 sm:grid-cols-2">
                        @forelse ($kandidat as $calon)
                            <label class="flex min-h-11 items-center gap-2 rounded-ctl px-2 hover:bg-page">
                                <input type="checkbox" name="anggota[]" value="{{ $calon->id_karyawan }}" class="size-5 shrink-0 accent-blue" @checked(in_array($calon->id_karyawan, array_map('intval', (array) old('anggota', []))))>
                                <span class="min-w-0"><span class="block truncate">{{ $calon->nama }}</span><span class="block truncate text-caption text-ink-2">{{ $calon->atasan ? 'Saat ini: '.$calon->atasan->nama : 'Belum punya atasan' }}</span></span>
                            </label>
                        @empty
                            <p class="p-2 text-ink-2">Tidak ada karyawan lain yang dapat dipindahkan.</p>
                        @endforelse
                    </div>
                    @error('anggota.*')<p class="mt-1 text-label text-bad-ink">{{ $message }}</p>@enderror
                </fieldset>
            </section>
        @endunless

        <div class="flex justify-end gap-2">
            <x-ui.button varian="sekunder" :href="route('admin.karyawan.index')">Batal</x-ui.button>
            <x-ui.button type="submit">Simpan</x-ui.button>
        </div>
    </form>
</x-layout.admin>
