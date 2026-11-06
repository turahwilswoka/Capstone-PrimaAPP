@props(['varian' => 'primer', 'href' => null, 'ikon' => null, 'besar' => false, 'type' => 'button'])
@php($kelas = 'tombol tombol-'.$varian.($besar ? ' tombol-besar' : ''))

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($kelas) }}>
        @if ($ikon) @svg('lucide-'.$ikon, 'size-5 shrink-0') @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" data-spinner-host {{ $attributes->class($kelas) }}>
        <svg data-spinner class="berputar hidden size-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/>
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
        @if ($ikon) @svg('lucide-'.$ikon, 'size-5 shrink-0') @endif
        {{ $slot }}
    </button>
@endif
