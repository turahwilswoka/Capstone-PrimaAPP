<x-layout.mobile judul="Presensi gagal" :nav="false">
    <div class="flex flex-1 flex-col p-4">
        <div class="pt-6 text-center">
            <span class="mx-auto flex size-[96px] items-center justify-center rounded-full bg-bad-tint">
                <span class="flex size-[68px] items-center justify-center rounded-full bg-bad-btn text-white">@svg('lucide-x', 'size-9')</span>
            </span>
            <h1 class="mt-4 text-h1">{{ $gagal['judul'] }}</h1>
            <p class="mt-1 text-ink-2">{{ $gagal['alasan'] }}</p>
        </div>

        <section class="kartu mt-5 p-4">
            <h2 class="mb-3 font-bold text-ink">Coba langkah berikut</h2>
            <ol class="space-y-3">
                @foreach ($gagal['langkah'] as $langkah)
                    <li class="flex items-start gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-info-tint text-caption font-semibold text-info-ink">{{ $loop->iteration }}</span>
                        {{ $langkah }}
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="mt-auto space-y-3 pt-6">
            <x-ui.button :href="route('m.presensi.index')" :besar="true">Coba Lagi</x-ui.button>
            <x-ui.button varian="sekunder" :href="auth()->user()->isKaryawan() ? route('m.beranda') : route('admin.dashboard')" :besar="true">Kembali ke Beranda</x-ui.button>
        </div>
    </div>
</x-layout.mobile>
