@props(['hapus'])

<li class="kartu flex items-center gap-3 p-3">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-file-text', 'size-5')</span>
    <span class="min-w-0 flex-1">
        <span class="block truncate font-semibold" x-text="b.nama"></span>
        <span class="block text-caption text-ink-2" x-text="b.info"></span>
    </span>
    <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-ctl text-bad-ink hover:bg-bad-tint" @click="{{ $hapus }}" :aria-label="'Hapus ' + b.nama">
        @svg('lucide-trash-2', 'size-5')
    </button>
</li>
