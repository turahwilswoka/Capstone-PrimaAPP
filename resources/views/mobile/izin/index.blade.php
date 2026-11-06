<x-layout.mobile judul="Pengajuan">
    <div class="flex flex-1 flex-col gap-3 p-4">
        <h1 class="text-h1">Pengajuan</h1>
        <x-mobile.tab-pengajuan aktif="izin" />

        @forelse ($daftar as $i)
            <a href="{{ route('m.izin.show', $i) }}" class="kartu block p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-ink">{{ $i->no_pengajuan }}</span>
                    <x-ui.badge :status="$i->status" />
                </div>
                <p class="mt-1 font-semibold text-ink">{{ $i->jenis->label() }} · {{ $i->rentangTanggal() }}</p>
                <p class="mt-0.5 text-ink-2">{{ $i->jumlahHari() }} hari · {{ $i->bukti_count }} bukti terlampir</p>
            </a>
        @empty
            <x-ui.empty teks="Belum ada pengajuan izin, sakit, atau cuti." aksi="Ajukan Izin atau Cuti" :href="route('m.izin.create')" ikon="calendar" />
        @endforelse

        <div class="sticky bottom-[76px] mt-auto flex justify-end pt-3">
            <a href="{{ route('m.izin.create') }}" class="tombol tombol-primer min-h-[52px] rounded-[10px] px-5 shadow-lg">@svg('lucide-plus', 'size-5') Ajukan Izin atau Cuti</a>
        </div>
    </div>
</x-layout.mobile>
