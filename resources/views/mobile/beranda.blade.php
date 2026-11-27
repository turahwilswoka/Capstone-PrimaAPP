@php
    use App\Support\Format;
    $pengguna = auth()->user();
    $belumDibaca = app(\App\Services\NotifikasiService::class)->jumlahBelumDibaca($pengguna);
    $sapaan = match (true) {
        now()->hour < 11 => 'Selamat pagi',
        now()->hour < 15 => 'Selamat siang',
        now()->hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
@endphp

<x-layout.mobile judul="Beranda">
    <x-slot:atasIsi>
        <header class="bg-navy px-4 pt-6 pb-[88px] text-white">
            <p class="ml-[68px] text-[13px] font-bold tracking-wide text-gold">PRIMA PRESENCE</p>
            <div class="mt-1 flex items-center gap-3">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-info-tint text-h2 !font-bold text-blue">{{ $pengguna->inisial() }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-[#DCE5F1]">{{ $sapaan }}</p>
                    <h1 class="truncate text-h1 !text-white">{{ $pengguna->nama }}</h1>
                </div>
                <a href="{{ route('notifikasi.index') }}" class="relative flex size-12 shrink-0 items-center justify-center rounded-full bg-blue/50" aria-label="Notifikasi">
                    @svg('lucide-bell', 'size-6')
                    <span data-lonceng-angka class="{{ $belumDibaca ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 flex size-[18px] items-center justify-center rounded-full bg-bad-btn text-[11px] font-semibold">{{ $belumDibaca }}</span>
                </a>
            </div>
            <p class="mt-2 ml-[68px] text-[13px] text-[#DCE5F1]">{{ $pengguna->nik }} · {{ $pengguna->jabatan }} · {{ $pengguna->departemen }}</p>
            <span class="mt-2 ml-[68px] block h-[3px] w-12 bg-gold" aria-hidden="true"></span>
        </header>
    </x-slot:atasIsi>

    <div class="-mt-[64px] space-y-4 px-4 pb-4">
        <section class="kartu p-4 shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <p class="text-ink-2">{{ Format::tanggalPanjang(now()) }}</p>
                @if ($pulang)
                    <x-ui.badge warna="ok" ikon="check">Selesai</x-ui.badge>
                @elseif ($masuk)
                    <x-ui.badge warna="{{ $masuk->terlambat ? 'warn' : 'ok' }}" ikon="check">Sudah masuk</x-ui.badge>
                @else
                    <x-ui.badge warna="netral" ikon="minus">Belum presensi</x-ui.badge>
                @endif
            </div>
            <p class="text-[40px] leading-[48px] font-bold text-navy" x-data="jamBerjalan" x-text="teks">{{ now()->format('H:i') }}</p>

            <dl class="mt-3 grid grid-cols-3 gap-2">
                @foreach ([['Masuk', $masuk?->waktu->format('H:i') ?? '--:--'], ['Pulang', $pulang?->waktu->format('H:i') ?? '--:--'], ['Jadwal', config('presensi.jam_masuk').'–'.config('presensi.jam_pulang')]] as [$label, $isi])
                    <div class="rounded-ctl bg-page p-2.5">
                        <dt class="text-caption text-ink-2">{{ $label }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $isi }}</dd>
                    </div>
                @endforeach
            </dl>

            <x-ui.button :href="route('m.presensi.index')" ikon="focus" :besar="true" class="mt-3">Presensi Face Scan</x-ui.button>
        </section>

        @if ($qrTersedia)
            <a href="{{ route('m.qr-dinas') }}" class="kartu flex items-center gap-3 p-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-qr-code', 'size-5')</span>
                <span class="min-w-0 flex-1"><span class="block font-semibold text-ink">QR dinas luar tersedia</span><span class="block text-label !font-normal text-ink-2">Unduh QR, lalu unggah saat presensi dinas.</span></span>
                @svg('lucide-chevron-right', 'size-5 shrink-0 text-ink-2')
            </a>
        @endif

        @if ($pengguna->isKaryawan())
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('m.lembur.index') }}" class="kartu flex flex-col gap-3 p-4">
                    <span class="flex size-10 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-clock', 'size-5')</span>
                    <span class="font-semibold text-ink">Ajukan Lembur</span>
                </a>
                <a href="{{ route('m.izin.index') }}" class="kartu flex flex-col gap-3 p-4">
                    <span class="flex size-10 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-calendar', 'size-5')</span>
                    <span class="font-semibold text-ink">Izin dan Cuti</span>
                </a>
            </div>

            <section class="kartu p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-h3">Pengajuan saya</h2>
                    <a href="{{ route('m.lembur.index') }}" class="tautan text-label">Lihat semua</a>
                </div>
                <dl class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-ctl bg-warn-tint p-2 text-warn-ink"><dd class="text-h2 !font-bold">{{ $ringkas['menunggu'] }}</dd><dt class="text-caption">Menunggu</dt></div>
                    <div class="rounded-ctl bg-ok-tint p-2 text-ok-ink"><dd class="text-h2 !font-bold">{{ $ringkas['disetujui'] }}</dd><dt class="text-caption">Disetujui</dt></div>
                    <div class="rounded-ctl bg-bad-tint p-2 text-bad-ink"><dd class="text-h2 !font-bold">{{ $ringkas['ditolak'] }}</dd><dt class="text-caption">Ditolak</dt></div>
                </dl>
            </section>
        @endif
    </div>
</x-layout.mobile>
