<x-layout.admin judul="Presensi" :cari-di="null">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" ini="Presensi" />
    <h1 class="text-[28px] leading-9 font-bold">Presensi</h1>
    <p class="mb-4 text-ink-2">{{ \App\Support\Format::tanggalPanjang($tanggal) }}. {{ $hadir }} karyawan hadir.</p>

    <form method="get" class="mb-4 flex flex-wrap items-end gap-3">
        <x-ui.date label="Tanggal" name="tanggal" :nilai="$tanggal" class="w-[190px]" @change="$el.closest('form').requestSubmit()" />
        <x-ui.select label="Karyawan" name="id_karyawan" kosong="Semua" :nilai="request('id_karyawan')" :pilihan="$pilihanKaryawan->pluck('nama', 'id_karyawan')" class="!w-[230px]" onchange="this.form.requestSubmit()" />
        <a href="{{ route('admin.presensi') }}" class="tautan flex min-h-11 items-center">Atur ulang filter</a>
    </form>

    <section class="kartu overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Tidak ada karyawan pada filter ini." aksi="Atur ulang filter" :href="route('admin.presensi')" ikon="users" />
        @else
            <x-ui.table :kepala="['Karyawan', 'Masuk', 'Pulang', 'Metode', 'Lokasi', 'Jarak', 'Status', 'Foto']">
                @foreach ($daftar as $k)
                    @php
                        $masuk = $k->presensi->first(fn ($p) => $p->jenis->value === 'masuk');
                        $pulang = $k->presensi->first(fn ($p) => $p->jenis->value === 'pulang');
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap"><p class="font-semibold text-navy">{{ $k->nama }}</p><p class="text-caption text-ink-2">{{ $k->nik }}</p></td>
                        <td>{{ $masuk?->waktu->format('H:i') ?? '--:--' }}</td>
                        <td>{{ $pulang?->waktu->format('H:i') ?? '--:--' }}</td>
                        <td class="whitespace-nowrap">{{ $masuk?->metode->label() ?? '-' }}</td>
                        <td class="whitespace-nowrap">{{ $masuk?->lokasi?->nama ?? ($masuk?->qr?->tujuanLengkap() ?? '-') }}</td>
                        <td class="whitespace-nowrap">{{ $masuk?->jarak_m !== null && $masuk ? round($masuk->jarak_m).' m' : '-' }}</td>
                        <td>
                            @if (! $masuk)
                                <x-ui.badge warna="netral" ikon="minus">Belum presensi</x-ui.badge>
                            @elseif ($masuk->isDinas())
                                <x-ui.badge warna="info" ikon="qr-code">Dinas Luar</x-ui.badge>
                            @elseif ($masuk->terlambat)
                                <x-ui.badge warna="warn" ikon="clock">Terlambat</x-ui.badge>
                            @else
                                <x-ui.badge warna="ok" ikon="check">Tepat waktu</x-ui.badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($masuk)<a href="{{ route('berkas.foto', $masuk) }}" target="_blank" rel="noopener" class="tautan">Masuk</a>@endif
                            @if ($pulang) · <a href="{{ route('berkas.foto', $pulang) }}" target="_blank" rel="noopener" class="tautan">Pulang</a>@endif
                            @unless ($masuk) - @endunless
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>
    <div class="mt-4">{{ $daftar->links() }}</div>
</x-layout.admin>
