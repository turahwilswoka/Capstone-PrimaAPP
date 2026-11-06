@props(['kunci'])

<p x-cloak x-show="pesan('{{ $kunci }}')" class="mt-1 flex items-start gap-1.5 text-label text-bad-ink">
    @svg('lucide-circle-alert', 'mt-px size-4 shrink-0')
    <span x-text="pesan('{{ $kunci }}')"></span>
</p>
