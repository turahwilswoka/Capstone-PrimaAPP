<x-layout.mobile judul="Detail Pengajuan" :kembali="route('m.izin.index')" :nav="false">
    <div class="flex-1 space-y-4 p-4">
        <section class="kartu p-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-h3 !font-bold">{{ $izin->no_pengajuan }}</h2>
                <x-ui.badge :status="$izin->status" />
            </div>
            <dl class="mt-2">
                <div class="baris-data"><dt>Jenis</dt><dd>{{ $izin->jenis->label() }}</dd></div>
                <div class="baris-data"><dt>Periode</dt><dd>{{ $izin->rentangTanggal() }}</dd></div>
                <div class="baris-data"><dt>Durasi</dt><dd>{{ $izin->jumlahHari() }} hari</dd></div>
                <div class="baris-data"><dt>Alasan</dt><dd>{{ $izin->alasan ?: '-' }}</dd></div>
            </dl>
        </section>

        <section class="kartu p-4">
            <h2 class="mb-2 text-h3 !font-bold">Bukti ({{ $izin->bukti->count() }})</h2>
            <ul class="space-y-2">
                @forelse ($izin->bukti as $b)
                    <li>
                        <a href="{{ route('berkas.bukti', $b) }}" target="_blank" rel="noopener" class="flex min-h-11 items-center gap-3 rounded-ctl border border-line p-2.5">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-file-text', 'size-5')</span>
                            <span class="min-w-0"><span class="block truncate font-semibold">{{ $b->nama_berkas }}</span><span class="text-caption text-ink-2">{{ $b->labelTipe() }} · {{ $b->labelUkuran() }}</span></span>
                        </a>
                    </li>
                @empty
                    <li class="text-ink-2">Belum ada bukti.</li>
                @endforelse
            </ul>
        </section>

        @if ($langkah)
            <section class="kartu p-4">
                <h2 class="mb-3 text-h3 !font-bold">Riwayat persetujuan</h2>
                <x-ui.timeline :langkah="$langkah" />
            </section>
        @endif
    </div>

    @can('ubah', $izin)
        <x-slot:kaki>
            <div class="sticky bottom-0 border-t border-line bg-surface p-4">
                <x-ui.button :href="route('m.izin.edit', $izin)" ikon="pencil" :besar="true">{{ $izin->status === \App\Enums\StatusPengajuan::Draf ? 'Lanjutkan Draf' : 'Revisi dan Kirim Ulang' }}</x-ui.button>
            </div>
        </x-slot:kaki>
    @endcan
</x-layout.mobile>
