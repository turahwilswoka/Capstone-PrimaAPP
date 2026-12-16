<x-layout.mobile judul="Pindai QR Dinas" :nav="false" :gelap="true">
    <div class="flex flex-1 flex-col" x-data="qrScan({ periksaUrl: @js(route('m.qr.periksa', [], false)), jenis: @js($jenis->value) })">
        <header class="flex items-center gap-3 px-4 py-3">
            <a href="{{ route('m.presensi.index') }}" class="flex size-11 items-center justify-center rounded-full bg-blue/50" aria-label="Tutup">@svg('lucide-x', 'size-5')</a>
            <h1 class="flex-1 text-h2 !text-white">Pindai QR Dinas</h1>
            <span class="lencana bg-blue/50 text-white"><span class="size-2 rounded-full bg-[#4ADE80]" aria-hidden="true"></span>Kamera aktif</span>
        </header>

        <div class="flex flex-1 flex-col items-center justify-center gap-3 px-6 py-4 text-center">
            <div id="pembaca-qr" class="w-full max-w-[300px] overflow-hidden rounded-card bg-black/20"></div>
            <div id="pembaca-berkas" class="hidden" aria-hidden="true"></div>
            <p class="text-h3 text-white">Unggah gambar QR atau arahkan kamera</p>
            <p class="lencana bg-blue/50 text-white" aria-live="polite">
                @svg('lucide-info', 'size-4')
                <span x-text="status === 'memeriksa' ? 'Memeriksa QR' : 'Mencari QR'"></span>
            </p>
            <p x-cloak x-show="galat" x-text="galat" class="rounded-card bg-bad-tint p-3 text-bad-ink" role="alert"></p>
        </div>

        <div class="bg-surface p-4 text-ink">
            <p class="mb-3 text-ink-2">QR diterbitkan atasan setelah HR menyetujui dinas Anda. Unduh QR di <a href="{{ route('m.qr-dinas') }}" class="tautan">QR Dinas Saya</a>, lalu unggah gambarnya di sini, atau pindai langsung dengan kamera. Selama periode dinas, radius lokasi tidak dipakai.</p>
            <label class="tombol tombol-primer tombol-besar mb-3 cursor-pointer has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-blue-accent">
                @svg('lucide-upload', 'size-5 shrink-0') Unggah Gambar QR
                <input type="file" accept="image/*" class="sr-only" @change="unggah($event)">
            </label>
            <x-ui.button varian="sekunder" :href="route('m.presensi.index')" :besar="true">Batal</x-ui.button>
        </div>
    </div>
</x-layout.mobile>
