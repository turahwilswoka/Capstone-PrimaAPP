<x-layout.mobile judul="QR tidak dapat dipakai" :nav="false">
    <div class="flex flex-1 flex-col p-4">
        <div class="pt-3 text-center">
            <span class="mx-auto flex size-[84px] items-center justify-center rounded-full bg-bad-tint">
                <span class="flex size-[60px] items-center justify-center rounded-full bg-bad text-white">@svg('lucide-x', 'size-8')</span>
            </span>
            <h1 class="mt-3 text-h1">QR tidak dapat dipakai</h1>
            <p class="mt-1 text-ink-2">{{ $penyebab }} Presensi belum tercatat.</p>
        </div>

        <section class="kartu mt-4 p-4">
            <h2 class="mb-2 font-bold text-ink">Penyebab yang mungkin</h2>
            <ol class="list-inside list-decimal space-y-1.5">
                <li>QR kedaluwarsa atau di luar periode dinas.</li>
                <li>QR dibuat untuk karyawan lain.</li>
                <li>QR dicabut oleh atasan.</li>
            </ol>
        </section>

        <x-ui.alert varian="warn" ikon="info" class="mt-4">Hubungi atasan (PIC) untuk meminta QR baru. Anda tidak dapat membuat QR sendiri.</x-ui.alert>

        <div class="mt-auto space-y-3 pt-6">
            <x-ui.button :href="route('m.qr.pindai', ['jenis' => $jenis->value])" :besar="true">Pindai Ulang</x-ui.button>
            <x-ui.button varian="sekunder" :href="route('m.presensi.index')" :besar="true">Kembali ke Presensi</x-ui.button>
        </div>
    </div>
</x-layout.mobile>
