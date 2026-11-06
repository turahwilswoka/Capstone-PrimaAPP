@props(['langkah' => []])

<ol class="space-y-0">
    @foreach ($langkah as $l)
        <li class="relative flex gap-3 pb-4 last:pb-0">
            @unless ($loop->last)
                <span class="absolute top-7 bottom-0 left-[13px] w-0.5 {{ $l['keadaan'] === 'selesai' ? 'bg-ok' : 'bg-line' }}" aria-hidden="true"></span>
            @endunless
            @switch($l['keadaan'])
                @case('selesai')
                    <span class="z-[1] flex size-7 shrink-0 items-center justify-center rounded-full bg-ok text-white">@svg('lucide-check', 'size-4')</span>
                    @break
                @case('gagal')
                    <span class="z-[1] flex size-7 shrink-0 items-center justify-center rounded-full bg-bad-btn text-white">@svg('lucide-x', 'size-4')</span>
                    @break
                @case('kembali')
                    <span class="z-[1] flex size-7 shrink-0 items-center justify-center rounded-full bg-info text-white">@svg('lucide-undo-2', 'size-4')</span>
                    @break
                @default
                    <span class="z-[1] flex size-7 shrink-0 items-center justify-center rounded-full border-2 border-warn bg-warn-tint text-warn-ink">@svg('lucide-clock', 'size-4')</span>
            @endswitch
            <div class="min-w-0">
                <p class="font-semibold text-ink">{{ $l['judul'] }}</p>
                @if ($l['sub'])
                    <p class="text-label !font-normal text-ink-2">{{ $l['sub'] }}</p>
                @endif
                @if ($l['catatan'])
                    <p class="mt-0.5 text-label !font-normal text-ink">{{ $l['catatan'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
