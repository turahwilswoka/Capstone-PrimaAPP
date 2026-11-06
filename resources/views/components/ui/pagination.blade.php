@if ($paginator->hasPages())
    @php
        $tombol = 'flex size-11 items-center justify-center rounded-ctl border border-[#C9D4E2] bg-surface transition-colors duration-150 hover:bg-page';
    @endphp
    <nav class="flex items-center gap-2" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="{{ $tombol }} opacity-40" aria-hidden="true">@svg('lucide-chevron-left', 'size-5')</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="{{ $tombol }}" aria-label="Halaman sebelumnya">@svg('lucide-chevron-left', 'size-5')</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-ink-2">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $halaman => $url)
                    @if ($halaman == $paginator->currentPage())
                        <span aria-current="page" class="flex size-11 items-center justify-center rounded-ctl bg-blue font-semibold text-white">{{ $halaman }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $tombol }}">{{ $halaman }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="{{ $tombol }}" aria-label="Halaman berikutnya">@svg('lucide-chevron-right', 'size-5')</a>
        @else
            <span class="{{ $tombol }} opacity-40" aria-hidden="true">@svg('lucide-chevron-right', 'size-5')</span>
        @endif
    </nav>
@endif
