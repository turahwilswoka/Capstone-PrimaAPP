@props(['id', 'judul', 'ikon', 'warna' => 'info', 'bukaOtomatis' => false])
@php($tile = ['ok' => 'bg-ok-tint text-ok-ink', 'bad' => 'bg-bad-tint text-bad-ink', 'info' => 'bg-info-tint text-info-ink'][$warna])

{{-- Elemen dialog bawaan browser menjebak fokus dan menutup dengan Esc tanpa pustaka tambahan. --}}
<dialog id="{{ $id }}" @if ($bukaOtomatis) data-buka-otomatis @endif aria-labelledby="{{ $id }}-judul"
        class="w-[calc(100vw-32px)] max-w-[420px] rounded-sheet bg-surface p-6 shadow-lg">
    <div class="mb-4 flex items-center gap-3">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $tile }}">@svg('lucide-'.$ikon, 'size-5')</span>
        <h2 id="{{ $id }}-judul" class="text-h3 !font-bold">{{ $judul }}</h2>
    </div>
    {{ $slot }}
</dialog>
