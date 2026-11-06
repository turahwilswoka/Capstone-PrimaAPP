@props(['induk', 'indukUrl', 'ini'])

<nav class="mb-2 text-ink-2" aria-label="Lokasi halaman">
    <a href="{{ $indukUrl }}" class="hover:underline">{{ $induk }}</a> / <strong class="text-navy">{{ $ini }}</strong>
</nav>
