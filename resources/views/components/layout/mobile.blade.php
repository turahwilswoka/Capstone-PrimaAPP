@props([
    'judul' => null,
    'kembali' => null,
    'nav' => true,
    'gelap' => false,
])
@php
    $pengguna = auth()->user();
    $menu = $pengguna->isKaryawan()
        ? [
            ['Beranda', 'm.beranda', 'house', 'm.beranda'],
            ['Presensi', 'm.presensi.index', 'focus', 'm.presensi.*'],
            ['Pengajuan', 'm.lembur.index', 'file-text', ['m.lembur.*', 'm.izin.*']],
            ['Riwayat', 'm.riwayat', 'clock', 'm.riwayat'],
            ['Profil', 'm.profil', 'user', 'm.profil'],
        ]
        : [
            ['Dashboard', 'admin.dashboard', 'house', 'admin.dashboard'],
            ['Presensi', 'm.presensi.index', 'focus', 'm.presensi.*'],
            ['Riwayat', 'm.riwayat', 'clock', 'm.riwayat'],
            ['Profil', 'm.profil', 'user', 'm.profil'],
        ];
@endphp

<x-layout.dasar :judul="$judul" body-class="bg-latar-mobile">
    <div class="mx-auto flex min-h-dvh w-full max-w-[430px] flex-col {{ $gelap ? 'bg-navy-deep text-white' : 'bg-page' }}">
        @if ($kembali)
            <header class="tanpa-cetak flex items-center gap-3 border-b border-line bg-surface px-4 py-3">
                <a href="{{ $kembali }}" class="flex size-11 items-center justify-center rounded-full bg-info-tint text-navy" aria-label="Kembali">
                    @svg('lucide-chevron-left', 'size-5')
                </a>
                <h1 class="text-h2 !font-bold">{{ $judul }}</h1>
            </header>
        @endif

        {{ $atasIsi ?? '' }}

        <main {{ $attributes->class(['flex min-h-0 flex-1 flex-col']) }}>
            {{ $slot }}
        </main>

        {{ $kaki ?? '' }}

        @if ($nav)
            <nav class="tanpa-cetak sticky bottom-0 z-10 grid auto-cols-fr grid-flow-col border-t border-line bg-surface pb-[env(safe-area-inset-bottom)]" aria-label="Navigasi utama">
                @foreach ($menu as [$label, $rute, $ikon, $pola])
                    @php($aktif = request()->routeIs($pola))
                    <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                       class="relative flex min-h-[60px] flex-col items-center justify-center gap-1 text-caption {{ $aktif ? 'font-semibold text-blue' : 'text-ink-2' }}">
                        @if ($aktif)
                            <span class="absolute inset-x-2 top-0 h-[3px] bg-blue"></span>
                        @endif
                        @svg('lucide-'.$ikon, 'size-[22px]')
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif
    </div>
</x-layout.dasar>
