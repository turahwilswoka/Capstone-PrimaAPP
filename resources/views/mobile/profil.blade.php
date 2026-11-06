<x-layout.mobile judul="Profil">
    <div class="flex flex-1 flex-col gap-4 p-4">
        <h1 class="text-h1">Profil</h1>

        <section class="kartu p-4">
            <div class="mb-2 flex items-center gap-3">
                <span class="flex size-14 items-center justify-center rounded-full bg-info-tint text-h2 !font-bold text-blue">{{ $pengguna->inisial() }}</span>
                <div class="min-w-0">
                    <p class="truncate text-h3">{{ $pengguna->nama }}</p>
                    <p class="text-ink-2">{{ $pengguna->labelPeran() }}</p>
                </div>
            </div>
            <dl>
                <div class="baris-data"><dt>NIK</dt><dd>{{ $pengguna->nik }}</dd></div>
                <div class="baris-data"><dt>Email</dt><dd>{{ $pengguna->email }}</dd></div>
                <div class="baris-data"><dt>Jabatan</dt><dd>{{ $pengguna->jabatan }}</dd></div>
                <div class="baris-data"><dt>Departemen</dt><dd>{{ $pengguna->departemen }}</dd></div>
                <div class="baris-data"><dt>Jenis karyawan</dt><dd>{{ ucfirst($pengguna->jenis) }}</dd></div>
                @if ($pengguna->atasan)
                    <div class="baris-data"><dt>Atasan (PIC)</dt><dd>{{ $pengguna->atasan->nama }}</dd></div>
                @endif
            </dl>
        </section>

        <form method="post" action="{{ route('m.profil.sandi') }}" class="kartu space-y-3 p-4">
            @csrf
            @method('PUT')
            <h2 class="text-h3">Ganti kata sandi</h2>
            <x-ui.input label="Kata sandi lama" name="sandi_lama" type="password" autocomplete="current-password" required />
            <x-ui.input label="Kata sandi baru" name="password" type="password" autocomplete="new-password" petunjuk="Minimal 8 karakter." required />
            <x-ui.input label="Ulangi kata sandi baru" name="password_confirmation" type="password" autocomplete="new-password" required />
            <x-ui.button type="submit" :besar="true">Simpan Kata Sandi</x-ui.button>
        </form>

        <form method="post" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" varian="sekunder" ikon="log-out" :besar="true">Keluar</x-ui.button>
        </form>
    </div>
</x-layout.mobile>
