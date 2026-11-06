@php($komponen = auth()->user()->isKaryawan() ? 'layout.mobile' : 'layout.admin')

<x-dynamic-component :component="$komponen" judul="Notifikasi">
    <div class="{{ auth()->user()->isKaryawan() ? 'flex flex-1 flex-col gap-3 p-4' : 'flex flex-col gap-3' }}">
        <div class="flex items-center justify-between gap-3">
            <h1 class="{{ auth()->user()->isKaryawan() ? 'text-h1' : 'text-[28px] leading-9 font-bold' }}">Notifikasi</h1>
            @if ($daftar->where('dibaca', false)->isNotEmpty())
                <form method="post" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <x-ui.button type="submit" varian="sekunder">Tandai semua dibaca</x-ui.button>
                </form>
            @endif
        </div>

        <div class="kartu overflow-hidden">
            @forelse ($daftar as $n)
                <form method="post" action="{{ route('notifikasi.baca', $n) }}" class="{{ $loop->first ? '' : 'border-t border-line' }}">
                    @csrf
                    <button type="submit" class="flex min-h-11 w-full items-start gap-3 p-4 text-left transition-colors duration-150 hover:bg-page {{ $n->dibaca ? '' : 'bg-info-tint/50' }}">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ str_starts_with($n->jenis, 'lembur_dadakan') ? 'bg-warn-tint text-warn-ink' : 'bg-info-tint text-info-ink' }}">
                            @svg(str_starts_with($n->jenis, 'lembur_dadakan') ? 'lucide-zap' : 'lucide-bell', 'size-5')
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-ink">{{ $n->judul }}</span>
                            <span class="block text-ink-2">{{ $n->isi }}</span>
                            <span class="mt-0.5 block text-caption text-ink-2">{{ \App\Support\Format::waktu($n->created_at) }}</span>
                        </span>
                        @unless ($n->dibaca)
                            <span class="lencana lencana-info shrink-0">Baru</span>
                        @endunless
                    </button>
                </form>
            @empty
                <x-ui.empty teks="Belum ada notifikasi." ikon="bell" />
            @endforelse
        </div>
        <div>{{ $daftar->links() }}</div>
    </div>
</x-dynamic-component>
