<x-layout.admin judul="Data Karyawan" :cari-di="route('admin.karyawan.index')" cari-petunjuk="Cari nama atau NIK">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" ini="Data Karyawan" />
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">Data Karyawan</h1>
            <p class="max-w-[680px] text-ink-2">Hanya HR yang mengelola akun. Akun HR bersifat tunggal; HR membuat akun Karyawan dan PIC, serta dapat memindahkan anggota tim ke PIC baru, misalnya saat PIC sedang dinas luar.</p>
        </div>
        <x-ui.button :href="route('admin.karyawan.create')" ikon="plus">Tambah Karyawan</x-ui.button>
    </div>

    @if ($errors->has('aktif'))
        <x-ui.alert varian="bad" class="mb-4">{{ $errors->first('aktif') }}</x-ui.alert>
    @endif

    <section class="kartu overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Tidak ada karyawan yang cocok dengan pencarian." aksi="Tambah Karyawan" :href="route('admin.karyawan.create')" ikon="users" />
        @else
            <x-ui.table :kepala="['Nama', 'NIK', 'Peran', 'Jenis', 'Jabatan', 'Departemen', 'Atasan / Tim', 'Status', 'Aksi']">
                @foreach ($daftar as $k)
                    <tr>
                        <td class="whitespace-nowrap"><p class="font-semibold text-navy">{{ $k->nama }}</p><p class="text-caption text-ink-2">{{ $k->email }}</p></td>
                        <td class="whitespace-nowrap">{{ $k->nik }}</td>
                        <td class="whitespace-nowrap">{{ $k->peran->label() }}</td>
                        <td>{{ ucfirst($k->jenis) }}</td>
                        <td class="whitespace-nowrap">{{ $k->jabatan }}</td>
                        <td class="whitespace-nowrap">{{ $k->departemen }}</td>
                        <td class="whitespace-nowrap">
                            @if ($k->isPic())
                                {{ $k->anggota_aktif }} anggota tim
                            @elseif ($k->isHr())
                                -
                            @else
                                {{ $k->atasan?->nama ?? '-' }}
                            @endif
                        </td>
                        <td>
                            @if ($k->aktif)
                                <x-ui.badge warna="ok" ikon="check">Aktif</x-ui.badge>
                            @else
                                <x-ui.badge warna="netral" ikon="minus">Nonaktif</x-ui.badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex gap-2">
                                <x-ui.button varian="sekunder" :href="route('admin.karyawan.edit', $k)" class="!min-h-9 !py-1.5">Ubah</x-ui.button>
                                {{-- Akun HR tunggal tidak dapat dinonaktifkan. --}}
                                @unless ($k->isHr())
                                    <form method="post" action="{{ route('admin.karyawan.aktif', $k) }}">
                                        @csrf
                                        <x-ui.button type="submit" varian="sekunder" class="!min-h-9 !py-1.5">{{ $k->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-ink-2">Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} karyawan</p>
        {{ $daftar->links() }}
    </div>
</x-layout.admin>
