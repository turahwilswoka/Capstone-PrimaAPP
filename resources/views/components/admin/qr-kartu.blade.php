@props(['qr', 'svg' => null, 'judul' => 'QR dinas luar'])
@php
    use App\Support\Format;
    $status = $qr->statusTurunan();
@endphp

<section class="kartu area-cetak-qr p-5">
    <div class="mb-3 flex items-center justify-between gap-2">
        <h2 class="text-h3 !font-bold">{{ $judul }}</h2>
        <x-ui.badge :status="$status" />
    </div>

    <div class="grid gap-4 sm:grid-cols-[auto_1fr]">
        <div>
            @if ($svg)
                <div id="gambar-qr" class="w-[200px] rounded-card border border-line p-2 [&_svg]:h-auto [&_svg]:w-full" aria-label="QR dinas {{ $qr->kode }}" role="img">{!! $svg !!}</div>
            @else
                <div class="flex min-h-[120px] w-[200px] items-center justify-center rounded-card border border-dashed border-[#C9D4E2] p-3 text-center text-label !font-normal text-ink-2">
                    {{ $status->dapatDicabut() ? 'QR lama ini tidak dapat ditampilkan ulang.' : 'QR tidak lagi berlaku.' }}
                </div>
            @endif
        </div>
        <dl>
            <div class="baris-data"><dt>Kode</dt><dd>{{ $qr->kode }}</dd></div>
            <div class="baris-data"><dt>Karyawan</dt><dd>{{ $qr->karyawan->nama }}</dd></div>
            <div class="baris-data"><dt>Tujuan</dt><dd>{{ $qr->tujuanLengkap() }}</dd></div>
            <div class="baris-data"><dt>Periode</dt><dd>{{ Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai) }}</dd></div>
            <div class="baris-data"><dt>Diterbitkan oleh</dt><dd>{{ $qr->pembuat->nama }} ({{ $qr->pembuat->isHr() ? 'HR' : 'PIC' }})</dd></div>
            @if ($qr->dinas)
                <div class="baris-data"><dt>Dinas luar</dt><dd><a href="{{ route('admin.dinas.show', $qr->dinas) }}" class="tautan">{{ $qr->dinas->no_pengajuan }}</a></dd></div>
            @endif
        </dl>
    </div>

    @if ($svg)
        <p class="tanpa-cetak mt-3 text-label !font-normal text-ink-2">Karyawan mengunduh QR ini sendiri di halaman QR Dinas Saya, lalu mengunggahnya saat presensi. Jangan dibagikan ke orang lain.</p>
        <div class="tanpa-cetak mt-3 flex flex-wrap gap-2">
            <x-ui.button varian="sekunder" ikon="download" onclick="unduhQrPng(document.querySelector('#gambar-qr svg'), '{{ $qr->kode }}.png')">Unduh PNG</x-ui.button>
            <x-ui.button varian="sekunder" ikon="printer" data-cetak>Cetak</x-ui.button>
            <x-ui.button ikon="send" onclick="kirimQr('{{ route('admin.qr.kirim', $qr, false) }}')">Kirim ke karyawan</x-ui.button>
        </div>
    @endif
</section>
