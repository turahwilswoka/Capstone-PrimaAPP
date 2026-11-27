@php
    use App\Support\Format;
@endphp

<x-layout.mobile judul="QR Dinas Saya" :kembali="route('m.presensi.index')" :nav="false">
    <div class="flex-1 space-y-4 p-4">
        <x-ui.alert ikon="qr-code">
            QR dinas luar diterbitkan atasan setelah HR menyetujui dinas Anda. Unduh QR di sini, lalu unggah gambarnya di halaman Pindai QR saat presensi. Jangan bagikan QR ke orang lain.
        </x-ui.alert>

        @forelse ($kartu as $item)
            @php
                $qr = $item['qr'];
                $status = $item['status'];
            @endphp
            <section class="kartu p-4" data-qr-kartu>
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-h3 !font-bold">{{ $qr->kode }}</h2>
                    <x-ui.badge :status="$status" />
                </div>

                @if ($item['svg'])
                    <div data-qr-gambar class="mx-auto w-[220px] rounded-card border border-line p-2 [&_svg]:h-auto [&_svg]:w-full" role="img" aria-label="QR dinas {{ $qr->kode }}">{!! $item['svg'] !!}</div>
                @elseif ($status->dapatDicabut())
                    <x-ui.alert varian="warn" ikon="info">QR lama ini tidak dapat diunduh ulang. Minta atasan menerbitkan QR baru.</x-ui.alert>
                @endif

                <dl class="mt-3">
                    <div class="baris-data"><dt>Tujuan</dt><dd>{{ $qr->tujuanLengkap() }}</dd></div>
                    <div class="baris-data"><dt>Periode</dt><dd>{{ Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai) }}</dd></div>
                    <div class="baris-data"><dt>Keperluan</dt><dd>{{ $qr->keperluan }}</dd></div>
                    <div class="baris-data"><dt>Diterbitkan oleh</dt><dd>{{ $qr->pembuat->nama }}</dd></div>
                </dl>

                @if ($item['svg'])
                    @if ($status === \App\Enums\StatusQr::Terjadwal)
                        <p class="mt-2 text-label !font-normal text-ink-2">QR berlaku mulai {{ Format::tanggalHari($qr->berlaku_mulai) }}. Anda sudah dapat mengunduhnya sekarang.</p>
                    @endif
                    <div class="mt-3 space-y-2">
                        <x-ui.button ikon="download" :besar="true" onclick="unduhQrPng(this.closest('[data-qr-kartu]').querySelector('[data-qr-gambar] svg'), '{{ $qr->kode }}.png')">Unduh QR</x-ui.button>
                        @if ($status === \App\Enums\StatusQr::Aktif)
                            <x-ui.button varian="sekunder" ikon="upload" :besar="true" :href="route('m.qr.pindai')">Unggah QR untuk presensi</x-ui.button>
                        @endif
                    </div>
                @elseif (! $status->dapatDicabut())
                    <p class="mt-2 text-label !font-normal text-ink-2">{{ $status->label() }}: QR ini tidak lagi dapat dipakai.</p>
                @endif
            </section>
        @empty
            <x-ui.empty teks="Belum ada QR dinas luar. QR diterbitkan atasan setelah dinas luar Anda disetujui HR." ikon="qr-code" />
        @endforelse
    </div>
</x-layout.mobile>
