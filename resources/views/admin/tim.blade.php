<x-layout.admin judul="Tim Saya">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" ini="Tim Saya" />
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">Tim Saya</h1>
            <p class="text-ink-2">{{ $tim->count() }} anggota tim. Status presensi {{ \App\Support\Format::tanggalPanjang(now()) }}.</p>
        </div>
        <div class="flex flex-wrap gap-2"><x-ui.button varian="sekunder" :href="route('admin.presensi')" ikon="focus">Presensi Tim</x-ui.button><x-ui.button varian="sekunder" :href="route('admin.rekap')" ikon="chart-no-axes-column">Rekap Tim</x-ui.button><x-ui.button :href="route('admin.qr.index')" ikon="qr-code">QR Dinas Luar</x-ui.button></div>
    </div>

    <section class="kartu overflow-hidden">
        @if ($tim->isEmpty())
            <x-ui.empty teks="Belum ada anggota tim. Admin HR mengatur atasan pada Data Karyawan." ikon="users" />
        @else
            <x-ui.table :kepala="['Nama', 'NIK', 'Jabatan', 'Jenis', 'Masuk', 'Pulang', 'Status']">
                @foreach ($tim as $k)
                    @php
                        $baris = $hariIni->get($k->id_karyawan, collect());
                        $masuk = $baris->first(fn ($p) => $p->jenis->value === 'masuk');
                        $pulang = $baris->first(fn ($p) => $p->jenis->value === 'pulang');
                    @endphp
                    <tr>
                        <td class="font-semibold whitespace-nowrap text-navy">{{ $k->nama }}</td>
                        <td class="whitespace-nowrap">{{ $k->nik }}</td>
                        <td>{{ $k->jabatan }}</td>
                        <td>{{ ucfirst($k->jenis) }}</td>
                        <td>{{ $masuk?->waktu->format('H:i') ?? '--:--' }}</td>
                        <td>{{ $pulang?->waktu->format('H:i') ?? '--:--' }}</td>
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
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>
</x-layout.admin>
