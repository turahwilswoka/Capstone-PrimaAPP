@php
    use App\Support\Format;
    $filterMenu = ['semua' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
@endphp

<x-layout.mobile judul="Pengajuan">
    <div class="flex flex-1 flex-col gap-3 p-4">
        <h1 class="text-h1">Pengajuan</h1>
        <x-mobile.tab-pengajuan aktif="lembur" />

        <div class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1">
            @foreach ($filterMenu as $kunci => $label)
                <a href="{{ route('m.lembur.index', $kunci === 'semua' ? [] : ['status' => $kunci]) }}" aria-current="{{ $filter === $kunci ? 'true' : 'false' }}"
                   class="pil !min-h-11 shrink-0 !px-3 !py-2 {{ $filter === $kunci ? '!border-blue !bg-blue' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        @forelse ($daftar as $l)
            <a href="{{ route('m.lembur.show', $l) }}" class="kartu block p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold whitespace-nowrap text-ink">{{ $l->no_pengajuan }}</span>
                    <x-ui.badge :status="$l->status" />
                </div>
                @if ($l->is_dadakan)<x-ui.badge warna="info" ikon="zap" class="mt-1">Dadakan</x-ui.badge>@endif
                <p class="mt-1.5 font-semibold text-ink">{{ $l->jadwal->isEmpty() ? 'Jadwal belum diisi' : $l->rentangTanggal().' · '.$l->rentangJam() }}</p>
                <p class="mt-1 text-ink-2">{{ $l->jadwal->count() }} jadwal · {{ $l->jenis_hari->label() }}@if ($l->diajukan_pada) · diajukan {{ $l->diajukan_pada->locale('id')->translatedFormat('j M') }}@endif</p>
            </a>
        @empty
            <x-ui.empty teks="Belum ada pengajuan lembur pada filter ini." aksi="Ajukan Lembur" :href="route('m.lembur.create')" />
        @endforelse

        <div class="sticky bottom-[76px] mt-auto flex flex-col items-end gap-2 pt-3">
            <a href="{{ route('m.lembur.dadakan') }}" class="tombol tombol-sekunder rounded-full shadow-lg">@svg('lucide-zap', 'size-5') Lembur Dadakan</a>
            <a href="{{ route('m.lembur.create') }}" class="tombol tombol-primer min-h-[52px] rounded-full px-5 shadow-lg">@svg('lucide-plus', 'size-5') Ajukan Lembur</a>
        </div>
    </div>
</x-layout.mobile>
