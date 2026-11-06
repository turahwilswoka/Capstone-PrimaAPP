@php
    use App\Support\Format;
    $dinas = $presensi->isDinas();
    $jenisLabel = $presensi->jenis->label();
@endphp

<x-layout.mobile judul="Presensi tercatat" :nav="false">
    <div class="flex flex-1 flex-col p-4">
        <div class="pt-6 text-center">
            <span class="mx-auto flex size-[96px] items-center justify-center rounded-full bg-ok-tint">
                <span class="flex size-[68px] items-center justify-center rounded-full bg-ok text-white">@svg('lucide-check', 'size-9')</span>
            </span>
            <h1 class="mt-4 text-h1">{{ $dinas ? 'Presensi dinas tercatat' : 'Presensi '.$presensi->jenis->value.' tercatat' }}</h1>
            <p class="mt-1 text-ink-2">Verifikasi simulasi berhasil.{{ $dinas ? ' Presensi diberi tanda Dinas Luar.' : '' }}</p>
        </div>

        <dl class="kartu mt-5 px-4 py-1">
            <div class="baris-data"><dt>Nama</dt><dd>{{ $presensi->karyawan->nama }}</dd></div>
            <div class="baris-data"><dt>NIK</dt><dd>{{ $presensi->karyawan->nik }}</dd></div>
            <div class="baris-data"><dt>Jenis</dt><dd>{{ $jenisLabel }}{{ $dinas ? ' (Dinas Luar)' : '' }}</dd></div>
            <div class="baris-data"><dt>Tanggal</dt><dd>{{ Format::tanggalHari($presensi->tanggal) }}</dd></div>
            <div class="baris-data"><dt>Jam</dt><dd>{{ $presensi->waktu->format('H:i') }}</dd></div>
            @if ($dinas)
                <div class="baris-data"><dt>Tujuan</dt><dd>{{ $presensi->qr?->tujuanLengkap() }}</dd></div>
            @else
                <div class="baris-data"><dt>Lokasi</dt><dd>{{ $presensi->lokasi?->nama }}</dd></div>
            @endif
            <div class="baris-data"><dt>Metode</dt><dd>{{ $presensi->metode->label() }}</dd></div>
        </dl>

        <div class="mt-auto space-y-3 pt-6">
            <x-ui.button :href="route('m.beranda')" :besar="true">Selesai</x-ui.button>
            <x-ui.button varian="sekunder" :href="route('m.riwayat')" :besar="true">Lihat Riwayat Presensi</x-ui.button>
        </div>
    </div>
</x-layout.mobile>
