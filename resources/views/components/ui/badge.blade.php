@props(['status' => null, 'warna' => null, 'ikon' => null])
@php
    $warna = $warna ?? $status?->warna() ?? 'netral';
    $ikon = $ikon ?? $status?->ikon();
@endphp

<span {{ $attributes->class(['lencana', 'lencana-'.$warna]) }}>
    @if ($ikon) @svg('lucide-'.$ikon, 'size-4 shrink-0') @endif
    {{ $slot->isEmpty() ? $status?->label() : $slot }}
</span>
