@props(['teks', 'aksi' => null, 'href' => null, 'ikon' => 'file-text'])

<div class="flex flex-col items-center gap-3 px-4 py-10 text-center">
    <span class="flex size-12 items-center justify-center rounded-full bg-info-tint text-info-ink">@svg('lucide-'.$ikon, 'size-6')</span>
    <p class="text-ink-2">{{ $teks }}</p>
    @if ($aksi && $href)
        <x-ui.button varian="sekunder" :href="$href">{{ $aksi }}</x-ui.button>
    @endif
</div>
