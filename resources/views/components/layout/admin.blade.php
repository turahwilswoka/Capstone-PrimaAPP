@props([
    'judul' => null,
    'cariDi' => null,
    'cariPetunjuk' => 'Cari karyawan, NIK, atau No PO',
])
@php
    $pengguna = auth()->user();
    $menu = $pengguna->isHr()
        ? [
            ['Dashboard', 'admin.dashboard', 'house', 'admin.dashboard'],
            ['Presensi', 'admin.presensi', 'focus', 'admin.presensi'],
            ['Pengajuan Lembur', 'admin.lembur.index', 'clock', 'admin.lembur.*'],
            ['Pengajuan Izin dan Cuti', 'admin.izin.index', 'calendar', 'admin.izin.*'],
            ['Dinas Luar', 'admin.dinas.index', 'plane', 'admin.dinas.*'],
            ['QR Dinas Luar', 'admin.qr.index', 'qr-code', 'admin.qr.*'],
            ['Data Karyawan', 'admin.karyawan.index', 'users', 'admin.karyawan.*'],
            ['Rekapitulasi dan Laporan', 'admin.rekap', 'chart-no-axes-column', 'admin.rekap*'],
            ['Notifikasi', 'notifikasi.index', 'bell', 'notifikasi.*'],
            ['Pengaturan', 'admin.pengaturan', 'settings', 'admin.pengaturan'],
            ['Hak Akses', 'admin.hak-akses', 'shield-check', 'admin.hak-akses'],
        ]
        : [
            ['Dashboard', 'admin.dashboard', 'house', 'admin.dashboard'],
            ['Persetujuan Lembur', 'admin.lembur.index', 'clock', 'admin.lembur.*'],
            ['Persetujuan Izin dan Cuti', 'admin.izin.index', 'calendar', 'admin.izin.*'],
            ['Pengajuan Dinas Luar', 'admin.dinas.index', 'plane', 'admin.dinas.*'],
            ['QR Dinas Luar', 'admin.qr.index', 'qr-code', 'admin.qr.*'],
            ['Tim Saya', 'admin.tim', 'users', 'admin.tim'],
            ['Notifikasi', 'notifikasi.index', 'bell', 'notifikasi.*'],
            ['Hak Akses', 'admin.hak-akses', 'shield-check', 'admin.hak-akses'],
        ];
    $belumDibaca = app(\App\Services\NotifikasiService::class)->jumlahBelumDibaca($pengguna);
    $dadakan = $pengguna->isHr()
        ? $pengguna->notifikasi()->where('jenis', 'lembur_dadakan')->where('dibaca', false)->latest('id_notifikasi')->first()
        : null;
@endphp

<x-layout.dasar :judul="$judul">
    <div class="min-h-screen lg:pl-60" x-data="{ menuTerbuka: false }">
        <aside class="tanpa-cetak fixed inset-y-0 left-0 z-30 flex w-60 flex-col bg-navy text-white transition-transform duration-150 lg:translate-x-0"
               :class="menuTerbuka ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            <div class="px-4 pt-5">
                <div class="flex justify-center rounded-ctl bg-navy-logo px-2 py-3">
                    <img src="{{ asset('images/logo-banner-gelap.png') }}" alt="PT Prima Surface Indonesia" width="150" class="h-auto w-[150px]">
                </div>
                <p class="mt-4 px-2 text-h3 text-white">Prima Presence</p>
                <p class="mt-3 px-2 text-[12px] font-semibold tracking-wide text-[#9FB3CC]">{{ $pengguna->isHr() ? 'MENU ADMIN HR' : 'MENU PIC' }}</p>
            </div>

            <nav class="mt-2 flex-1 space-y-1 overflow-y-auto px-4" aria-label="Menu utama">
                @foreach ($menu as [$label, $rute, $ikon, $pola])
                    @php($aktif = request()->routeIs($pola))
                    <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                       class="flex min-h-11 items-center gap-3 rounded-ctl border-l-[3px] px-3 py-2 transition-colors duration-150 {{ $aktif ? 'border-gold bg-blue font-semibold text-white' : 'border-transparent text-[#DCE5F1] hover:bg-white/10' }}">
                        @svg('lucide-'.$ikon, 'size-5 shrink-0')
                        <span class="leading-[18px]">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mx-4 border-t border-white/15 pt-3 pb-4">
                <a href="{{ route('m.presensi.index') }}" class="mb-3 inline-flex min-h-8 items-center gap-2 text-caption text-[#DCE5F1] hover:text-white">
                    @svg('lucide-focus', 'size-4') Presensi saya
                </a>
                <div class="flex items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-info-tint font-semibold text-blue">{{ $pengguna->inisial() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $pengguna->nama }}</p>
                        <p class="truncate text-caption text-[#C7D4E5]">{{ $pengguna->labelPeran() }}</p>
                    </div>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex size-10 items-center justify-center rounded-ctl hover:bg-white/10" aria-label="Keluar" title="Keluar">
                            @svg('lucide-log-out', 'size-5')
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div x-cloak x-show="menuTerbuka" @click="menuTerbuka = false" class="fixed inset-0 z-20 bg-ink/50 lg:hidden"></div>

        <header class="tanpa-cetak sticky top-0 z-10 flex h-[60px] items-center gap-4 border-b border-line bg-surface px-4 lg:px-8">
            <button type="button" class="flex size-11 items-center justify-center rounded-ctl lg:hidden" @click="menuTerbuka = true" aria-label="Buka menu">
                @svg('lucide-menu', 'size-6')
            </button>

            <form method="get" action="{{ $cariDi ?? route('admin.lembur.index') }}" class="w-full max-w-[385px]" role="search">
                <label class="relative block">
                    <span class="sr-only">{{ $cariPetunjuk }}</span>
                    @svg('lucide-search', 'pointer-events-none absolute top-1/2 left-3 size-[18px] -translate-y-1/2 text-ink-2')
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $cariPetunjuk }}" class="kontrol !min-h-10 !py-2 pl-10 !bg-page">
                </label>
            </form>

            <div data-banner-dadakan class="{{ $dadakan ? 'flex' : 'hidden' }} min-w-0 items-center gap-2 rounded-ctl border border-warn/50 bg-warn-tint px-3 py-2 text-[13px] text-warn-ink max-[1100px]:hidden">
                @svg('lucide-zap', 'size-4 shrink-0')
                <span class="truncate"><strong>Notifikasi baru:</strong>
                    <span data-isi>{{ $dadakan ? $dadakan->isi.' '.$dadakan->created_at->format('H:i') : '' }}</span></span>
                <a href="{{ $dadakan?->tautan ?? '#' }}" class="font-semibold underline">Lihat</a>
            </div>

            <a href="{{ route('notifikasi.index') }}" class="relative ml-auto flex size-11 shrink-0 items-center justify-center rounded-ctl hover:bg-page" aria-label="Notifikasi">
                @svg('lucide-bell', 'size-6 text-navy')
                <span data-lonceng-angka class="{{ $belumDibaca ? '' : 'hidden' }} absolute top-0.5 right-0.5 flex size-[18px] items-center justify-center rounded-full bg-bad-btn text-[11px] font-semibold text-white">{{ $belumDibaca }}</span>
            </a>
        </header>

        <main class="p-4 lg:p-8">
            {{ $slot }}
        </main>
    </div>
</x-layout.dasar>
