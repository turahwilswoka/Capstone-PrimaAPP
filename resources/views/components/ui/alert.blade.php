@props(['varian' => 'info', 'ikon' => null])
@php
    [$kelas, $ikonBawaan] = [
        'info' => ['bg-info-tint text-info-ink', 'info'],
        'warn' => ['bg-warn-tint text-warn-ink', 'zap'],
        'bad' => ['bg-bad-tint text-bad-ink border border-bad/40', 'circle-alert'],
    ][$varian];
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-card p-3.5', $kelas]) }} @if ($varian === 'bad') role="alert" @endif>
    @svg('lucide-'.($ikon ?? $ikonBawaan), 'mt-px size-5 shrink-0')
    <div class="min-w-0">{{ $slot }}</div>
</div>
