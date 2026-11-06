@php
    use App\Enums\StatusPengajuan;
    use App\Support\Format;
    $revisi = $lembur->riwayat->where('keputusan', \App\Enums\Keputusan::Dikembalikan)->last();
@endphp

<x-layout.mobile judul="Detail Lembur" :kembali="route('m.lembur.index')" :nav="false">
    <div class="flex-1 space-y-4 p-4">
        <section class="kartu p-4">
            <h2 class="text-h3 !font-bold">{{ $lembur->no_pengajuan }}</h2>
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                @if ($lembur->is_dadakan)<x-ui.badge warna="info" ikon="zap">Dadakan</x-ui.badge>@endif
                <x-ui.badge :status="$lembur->status" />
            </div>
            <dl class="mt-2">
                <div class="baris-data"><dt>Karyawan</dt><dd>{{ $lembur->karyawan->nama }} · {{ $lembur->karyawan->nik }}</dd></div>
                <div class="baris-data"><dt>No PO</dt><dd>{{ $lembur->no_po }}</dd></div>
                <div class="baris-data"><dt>Lokasi kerja</dt><dd>{{ $lembur->lokasi->nama }}</dd></div>
                <div class="baris-data"><dt>Jenis hari</dt><dd>{{ $lembur->jenis_hari->label() }}</dd></div>
                @if ($lembur->alasan_mendesak)
                    <div class="baris-data"><dt>Alasan mendesak</dt><dd>{{ $lembur->alasan_mendesak }}</dd></div>
                @endif
                <div class="baris-data"><dt>Uraian</dt><dd>{{ $lembur->uraian ?: '-' }}</dd></div>
            </dl>
        </section>

        <section class="kartu p-4">
            <h2 class="mb-1 text-h3 !font-bold">Jadwal lembur</h2>
            @forelse ($lembur->jadwal as $j)
                <div class="baris-data !font-normal"><span>{{ Format::tanggalHari($j->tanggal) }}</span><strong>{{ $j->jamMulai() }} – {{ $j->jamSelesai() }}</strong></div>
            @empty
                <p class="text-ink-2">Jadwal belum diisi.</p>
            @endforelse
        </section>

        @if ($langkah)
            <section class="kartu p-4">
                <h2 class="mb-3 text-h3 !font-bold">{{ $lembur->is_dadakan ? 'Riwayat dan notifikasi' : 'Riwayat persetujuan' }}</h2>
                <x-ui.timeline :langkah="$langkah" />
            </section>
        @endif

        @if ($lembur->status === StatusPengajuan::Dikembalikan && $revisi)
            <x-ui.alert ikon="undo-2"><strong>Catatan revisi:</strong> {{ $revisi->catatan }}</x-ui.alert>
        @endif
    </div>

    <x-slot:kaki>
        <div class="sticky bottom-0 space-y-2 border-t border-line bg-surface p-4">
            @can('ubah', $lembur)
                <x-ui.button :href="route('m.lembur.edit', $lembur)" ikon="pencil" :besar="true">{{ $lembur->status === StatusPengajuan::Draf ? 'Lanjutkan Draf' : 'Revisi dan Kirim Ulang' }}</x-ui.button>
            @endcan
            @can('lihatSpl', $lembur)
                <x-ui.button varian="sekunder" :href="route('spl.show', $lembur)" ikon="file-text" :besar="true">Lihat Surat Perintah Lembur</x-ui.button>
            @endcan
        </div>
    </x-slot:kaki>
</x-layout.mobile>
