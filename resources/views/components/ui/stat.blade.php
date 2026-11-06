@props(['label', 'nilai', 'sub', 'ikon', 'warna' => 'info'])
@php($tile = ['info' => 'bg-info-tint text-info-ink', 'ok' => 'bg-ok-tint text-ok-ink', 'warn' => 'bg-warn-tint text-warn-ink'][$warna])

<div class="kartu flex items-center gap-4 p-4">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-card {{ $tile }}">@svg('lucide-'.$ikon, 'size-6')</span>
    <div class="min-w-0">
        <p class="text-ink-2">{{ $label }}</p>
        <p class="text-display leading-8 text-navy">{{ $nilai }}</p>
        <p class="truncate text-label !font-normal text-ink-2">{{ $sub }}</p>
    </div>
</div>
