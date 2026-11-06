<x-layout.mobile judul="Riwayat">
    <div class="flex flex-1 flex-col gap-3 p-4">
        <h1 class="text-h1">Riwayat</h1>

        <form method="get" class="kartu flex items-end gap-2 p-3">
            <x-ui.input label="Bulan" name="bulan" type="month" :nilai="$bulan" class="!min-h-11" onchange="this.form.requestSubmit()" />
            <noscript><button class="tombol tombol-primer">Tampilkan</button></noscript>
        </form>

        @if (auth()->user()->isKaryawan())
            <a href="{{ route('m.lembur.index') }}" class="tautan inline-flex min-h-11 items-center gap-2">@svg('lucide-file-text', 'size-5') Lihat riwayat pengajuan</a>
        @endif

        @forelse ($hari as $tanggal => $baris)
            @php
                $masuk = $baris->first(fn ($p) => $p->jenis->value === 'masuk');
                $pulang = $baris->first(fn ($p) => $p->jenis->value === 'pulang');
                $dinas = $baris->contains(fn ($p) => $p->isDinas());
            @endphp
            <section class="kartu p-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-semibold text-ink">{{ \App\Support\Format::tanggalHari($baris->first()->tanggal) }}</h2>
                    @if ($dinas)
                        <x-ui.badge warna="info" ikon="qr-code">Dinas Luar</x-ui.badge>
                    @elseif ($masuk?->terlambat)
                        <x-ui.badge warna="warn" ikon="clock">Terlambat</x-ui.badge>
                    @else
                        <x-ui.badge warna="ok" ikon="check">Tepat waktu</x-ui.badge>
                    @endif
                </div>
                <p class="mt-1.5 text-ink-2">Masuk <strong class="text-ink">{{ $masuk?->waktu->format('H:i') ?? '--:--' }}</strong> · Pulang <strong class="text-ink">{{ $pulang?->waktu->format('H:i') ?? '--:--' }}</strong></p>
            </section>
        @empty
            <x-ui.empty teks="Belum ada presensi pada bulan ini." aksi="Buka Presensi" :href="route('m.presensi.index')" ikon="clock" />
        @endforelse
    </div>
</x-layout.mobile>
