<x-layout.dasar :judul="'SPL '.$lembur->no_pengajuan">
    <div x-data="zoomSurat(.8)">
        <header class="tanpa-cetak flex flex-wrap items-center gap-3 border-b border-line bg-surface px-4 py-3 lg:gap-5 lg:px-8">
            <a href="{{ $kembali }}" class="tautan flex min-h-11 items-center gap-1.5">@svg('lucide-chevron-left', 'size-5') Kembali ke Detail</a>
            <span class="hidden h-7 w-px bg-line sm:block" aria-hidden="true"></span>
            <h1 class="text-h3 !font-bold">Surat Perintah Lembur · {{ $lembur->no_pengajuan }}</h1>
            <x-ui.badge :status="$lembur->status" />
        </header>

        <main class="grid items-start gap-6 p-4 lg:grid-cols-[1fr_300px] lg:p-8 print:block print:p-0">
            <div class="wadah-surat min-w-0 overflow-x-auto">
                <div class="tanpa-cetak mx-auto mb-4 flex w-fit items-center gap-3 rounded-card border border-line bg-surface px-3 py-1.5">
                    <button type="button" class="flex size-11 items-center justify-center rounded-ctl hover:bg-page" @click="ubah(-.1)" aria-label="Perkecil">@svg('lucide-minus', 'size-5')</button>
                    <span class="w-12 text-center font-semibold" x-text="Math.round(zoom * 100) + '%'">80%</span>
                    <button type="button" class="flex size-11 items-center justify-center rounded-ctl hover:bg-page" @click="ubah(.1)" aria-label="Perbesar">@svg('lucide-plus', 'size-5')</button>
                    <span class="h-6 w-px bg-line" aria-hidden="true"></span>
                    <span class="text-ink-2">Halaman 1 dari 1 · A4</span>
                </div>
                <div class="surat-a4 mx-auto w-fit" :style="`zoom:${zoom}`" style="zoom:.8">
                    <x-spl.letter :lembur="$lembur" />
                </div>
            </div>

            <aside class="tanpa-cetak space-y-4">
                <section class="kartu p-5">
                    <h2 class="mb-2 text-h3 !font-bold">Dokumen</h2>
                    <dl>
                        <div class="baris-data !border-0 !py-1.5"><dt>No Pengajuan</dt><dd>{{ $lembur->no_pengajuan }}</dd></div>
                        <div class="baris-data !border-0 !py-1.5"><dt>Karyawan</dt><dd>{{ $lembur->karyawan->nama }}</dd></div>
                        <div class="baris-data !border-0 !py-1.5"><dt>No PO</dt><dd>{{ $lembur->no_po }}</dd></div>
                        <div class="baris-data !border-0 !py-1.5"><dt>Lembur pada</dt><dd>{{ $lembur->rentangTanggal() }}</dd></div>
                        <div class="baris-data !border-0 !py-1.5"><dt>Format</dt><dd>A4, 1 halaman</dd></div>
                    </dl>
                    <x-ui.button :href="route('spl.pdf', $lembur)" ikon="download" class="mt-3 w-full">Unduh PDF</x-ui.button>
                    <x-ui.button varian="sekunder" ikon="printer" data-cetak class="mt-2 w-full">Cetak</x-ui.button>
                </section>
                <x-ui.alert>Nama Manager HRD dan tanda tangan sengaja kosong. Tanda tangan dan stempel tidak dibuat oleh aplikasi ini.</x-ui.alert>
                <x-ui.card judul="Status persetujuan">
                    <x-ui.timeline :langkah="$langkah" />
                </x-ui.card>
            </aside>
        </main>
    </div>
</x-layout.dasar>
