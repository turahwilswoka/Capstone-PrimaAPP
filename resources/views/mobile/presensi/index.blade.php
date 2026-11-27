@php
    use App\Support\Format;
    $jenisAwal = $masuk && ! $pulang ? 'pulang' : 'masuk';
@endphp

<x-layout.mobile judul="Presensi">
    <div class="flex flex-1 flex-col gap-4 p-4" x-data="halamanPresensi({
        cekUrl: @js(route('m.presensi.cek-lokasi', [], false)),
        scanUrl: @js(route('m.presensi.scan', [], false)),
        pindaiUrl: @js(route('m.qr.pindai', [], false)),
        jenisAwal: @js($jenisAwal),
        sudah: @js(['masuk' => $masuk?->waktu->format('H:i'), 'pulang' => $pulang?->waktu->format('H:i')]),
    })">
        <header>
            <h1 class="text-h1">Presensi</h1>
            <p class="text-ink-2">{{ Format::tanggalPanjang(now()) }}</p>
        </header>

        <div class="tab-segmen" role="tablist" aria-label="Jenis presensi">
            <button type="button" role="tab" :aria-selected="jenis === 'masuk'" @click="jenis = 'masuk'">Presensi Masuk</button>
            <button type="button" role="tab" :aria-selected="jenis === 'pulang'" @click="jenis = 'pulang'">Presensi Pulang</button>
        </div>

        <dl class="kartu space-y-2 p-4">
            <div class="flex justify-between"><dt class="text-ink-2">Jadwal kerja</dt><dd class="font-semibold">{{ config('presensi.jam_masuk') }} – {{ config('presensi.jam_pulang') }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-2">Jam masuk</dt><dd class="font-semibold">{{ $masuk?->waktu->format('H:i') ?? '--:--' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-2">Jam pulang</dt><dd class="font-semibold">{{ $pulang?->waktu->format('H:i') ?? '--:--' }}</dd></div>
        </dl>

        <section class="kartu flex flex-col gap-3 p-4">
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-map-pin', 'size-5')</span>
                <div class="min-w-0">
                    <p class="font-semibold" x-text="area?.lokasi ?? @js($lokasi?->nama ?? 'Belum ada lokasi aktif')">{{ $lokasi?->nama ?? 'Belum ada lokasi aktif' }}</p>
                    <p class="text-label !font-normal text-ink-2">Lokasi kerja terdaftar. Radius presensi <span x-text="area?.radius ?? @js($lokasi?->radius_m)">{{ $lokasi?->radius_m }}</span> m</p>
                </div>
            </div>

            <div class="flex min-h-11 items-center justify-between gap-2">
                <span>Izin kamera</span>
                <x-mobile.chip-izin status="izinKamera" minta="mintaKamera()" />
            </div>
            <div class="flex min-h-11 items-center justify-between gap-2">
                <span>Izin lokasi</span>
                <x-mobile.chip-izin status="izinLokasi" minta="mintaLokasi()" />
            </div>
            <p x-cloak x-show="izinKamera === 'denied' || izinLokasi === 'denied'" class="text-label !font-normal text-bad-ink">
                Izin ditolak. Buka menu gembok di bilah alamat browser, izinkan Kamera dan Lokasi, lalu muat ulang halaman.
            </p>
        </section>

        <x-ui.alert varian="bad" x-cloak x-show="diblokir">
            <span x-text="pesanBingkai"></span> Alamat: <strong x-text="window.location.origin"></strong>
        </x-ui.alert>
        <x-ui.alert varian="bad" x-cloak x-show="!konteksAman && !diblokir">
            Browser memblokir kamera dan lokasi di alamat ini. Buka aplikasi lewat localhost atau tautan https.
        </x-ui.alert>
        <x-ui.alert varian="bad" x-cloak x-show="area && area.sah === false && area.jarak !== null" data-uji="luar-area">
            Anda berada di luar area kerja (<span x-text="area?.jarak"></span> m dari <span x-text="area?.lokasi"></span>).
        </x-ui.alert>
        <x-ui.alert varian="bad" x-cloak x-show="area?.galat">
            Lokasi tidak terbaca. Periksa GPS perangkat, lalu <button type="button" class="font-semibold underline" @click="mintaLokasi()">coba lagi</button>.
        </x-ui.alert>
        <x-ui.alert varian="info" ikon="check" x-cloak x-show="sudahTercatat">
            <span x-text="(jenis === 'masuk' ? 'Presensi masuk' : 'Presensi pulang') + ' hari ini sudah tercatat pukul ' + sudahTercatat + '.'"></span>
        </x-ui.alert>

        <x-ui.alert ikon="qr-code">
            <strong>Dinas luar kota atau luar negeri?</strong> Presensi memakai QR yang diterbitkan atasan setelah HR menyetujui dinas Anda, bukan radius lokasi. Unduh QR di QR Dinas Saya, lalu unggah di sini. Verifikasi wajah tetap dilakukan.
        </x-ui.alert>

        <section class="rounded-card bg-info-tint p-4">
            <h2 class="mb-2 text-h3 !text-info-ink">Sebelum memindai</h2>
            <ol class="space-y-2">
                @foreach (['Wajah terlihat penuh dan tidak tertutup.', 'Cahaya cukup, hindari cahaya dari belakang.', 'Pegang ponsel setinggi wajah.'] as $langkah)
                    <li class="flex items-start gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-blue text-caption font-semibold text-white">{{ $loop->iteration }}</span>
                        {{ $langkah }}
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="mt-auto space-y-3">
            <x-ui.button ikon="focus" :besar="true" ::disabled="!bisaMulai" @click="mulai()">Mulai Face Scan</x-ui.button>
            <x-ui.button varian="sekunder" ikon="qr-code" :besar="true" ::disabled="!!sudahTercatat" @click="pindaiQr()">Dinas luar? Unggah atau pindai QR</x-ui.button>
            <a href="{{ route('m.qr-dinas') }}" class="tautan flex min-h-11 items-center justify-center gap-2">@svg('lucide-download', 'size-5') QR Dinas Saya</a>
        </div>
    </div>
</x-layout.mobile>
