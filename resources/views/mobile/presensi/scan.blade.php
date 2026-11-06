@php($mode = $qr ? 'dinas' : 'biasa')

<x-layout.mobile judul="Face Scan" :nav="false" :gelap="true">
    <div class="flex flex-1 flex-col" x-data="faceScan({
        kirimUrl: @js(route('m.presensi.kirim', [], false)),
        jenis: @js($jenis->value),
        mode: @js($mode),
        kembaliUrl: @js(route('m.presensi.index', [], false)),
    })">
        <header class="flex items-center gap-3 bg-[#0D1B2E] px-4 py-3">
            <button type="button" class="flex size-11 items-center justify-center rounded-full bg-white/15 disabled:opacity-40" @click="batal()" :disabled="fase === 'verifikasi'" aria-label="Tutup">
                @svg('lucide-x', 'size-5')
            </button>
            <h1 class="flex-1 text-h2 !text-white">Face Scan</h1>
            <span class="lencana bg-white/15 text-white">
                <span class="size-2 rounded-full bg-[#4ADE80]" aria-hidden="true"></span>
                {{ $qr ? 'Mode dinas luar' : 'Kamera aktif' }}
            </span>
        </header>
        <p class="px-4 pt-2 text-caption text-[#C7D4E5]">Mode simulasi</p>

        <div class="flex flex-1 flex-col items-center justify-center gap-4 px-6 py-4">
            <div class="relative aspect-[3/4] w-[min(68vw,264px)] overflow-hidden rounded-[50%] border-4 bg-[#1C2E4A] transition-colors duration-150"
                 :class="fase === 'verifikasi' || fase === 'terdeteksi' ? 'border-blue-accent' : 'border-white'">
                <video x-ref="video" x-show="aliran" playsinline muted class="size-full -scale-x-100 object-cover"></video>
            </div>

            <template x-if="fase === 'verifikasi'">
                <div class="w-full max-w-[264px] text-center">
                    <p class="text-h3 text-white">Memverifikasi wajah</p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/20">
                        <div class="h-full rounded-full bg-blue-accent transition-[width] duration-150" :style="`width:${progres}%`"></div>
                    </div>
                    <p class="mt-2 text-[#C7D4E5]">Mohon tunggu, jangan keluar dari layar ini.</p>
                </div>
            </template>

            <template x-if="fase === 'galat'">
                <p class="rounded-card bg-bad-tint p-3 text-center text-bad-ink" role="alert" x-text="galat"></p>
            </template>

            <template x-if="fase === 'memuat' || fase === 'mencari' || fase === 'terdeteksi'">
                <div class="text-center">
                    <p class="text-h3 text-white">Posisikan wajah di dalam bingkai</p>
                    <p class="lencana mt-2 bg-white/15 text-white" aria-live="polite">
                        @svg('lucide-circle-alert', 'size-4')
                        <span x-text="fase === 'terdeteksi' ? 'Wajah terdeteksi' : 'Wajah belum terdeteksi'"></span>
                    </p>
                </div>
            </template>
        </div>

        <div class="rounded-t-sheet bg-surface p-4 text-ink">
            <dl>
                <div class="baris-data !border-0 !py-1.5"><dt>Jenis presensi</dt><dd>{{ $jenis->label() }}</dd></div>
                <div class="baris-data !border-0 !py-1.5"><dt>Lokasi</dt><dd>{{ $qr ? 'Dinas luar: '.$qr->tujuan.' (QR)' : 'Sesuai lokasi perangkat' }}</dd></div>
            </dl>
            <template x-if="fase === 'galat'">
                <a href="{{ request()->fullUrl() }}" class="tombol tombol-primer tombol-besar mt-2">Coba Lagi</a>
            </template>
            <button type="button" class="tombol tombol-sekunder tombol-besar mt-2" @click="batal()" :disabled="fase === 'verifikasi'">Batal</button>
        </div>
    </div>
</x-layout.mobile>
