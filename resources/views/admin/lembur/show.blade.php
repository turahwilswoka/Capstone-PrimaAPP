@php
    use App\Support\Format;
    $k = $lembur->karyawan;
    $judulIndeks = auth()->user()->isHr() ? 'Pengajuan Lembur' : 'Persetujuan Lembur';
    $catatan = $lembur->riwayat->first(fn ($r) => $r->tahap === 'karyawan' && $r->catatan)?->catatan;
    $bisaPutuskan = auth()->user()->can('putuskan', $lembur);
    $konteks = $lembur->no_pengajuan.' · '.$k->nama.' · '.$lembur->rentangTanggal();
@endphp

<x-layout.admin :judul="$lembur->no_pengajuan">
    <x-admin.remah :induk="$judulIndeks" :induk-url="route('admin.lembur.index')" :ini="$lembur->no_pengajuan" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] leading-9 font-bold">{{ $lembur->no_pengajuan }}</h1>
            @if ($lembur->is_dadakan)<x-ui.badge warna="info" ikon="zap">Dadakan</x-ui.badge>@endif
            <x-ui.badge :status="$lembur->status" />
        </div>
        @if ($bisaPutuskan)
            <x-admin.tombol-keputusan />
        @endif
    </div>

    @if ($lembur->is_dadakan)
        <x-ui.alert varian="warn" class="mb-4">
            <strong>Lembur dadakan.</strong> Pengajuan ini langsung dikirim ke HR pada {{ Format::waktu($lembur->diajukan_pada) }}. Proses tetap memerlukan keputusan HR dan Surat Perintah Lembur.
        </x-ui.alert>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-[1.75fr_1fr]">
        <div class="space-y-4">
            <x-ui.card judul="Informasi karyawan dan lembur">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-3">
                    @foreach (['Nama Karyawan' => $k->nama, 'NIK' => $k->nik, 'Departemen' => $k->departemen, 'Jabatan' => $k->jabatan, 'No PO' => $lembur->no_po, 'Lokasi Kerja' => $lembur->lokasi->nama, 'Jenis hari' => $lembur->jenis_hari->label(), $lembur->is_dadakan ? 'Jenis pengajuan' : 'Lembur pada' => $lembur->is_dadakan ? 'Lembur dadakan' : $lembur->rentangTanggal()] as $label => $isi)
                        <div><dt class="text-label !font-normal text-ink-2">{{ $label }}</dt><dd class="font-semibold text-navy">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-3 space-y-3 border-t border-line pt-3">
                    @if ($lembur->alasan_mendesak)
                        <div><p class="text-label !font-normal text-ink-2">Alasan mendesak</p><p>{{ $lembur->alasan_mendesak }}</p></div>
                    @endif
                    <div><p class="text-label !font-normal text-ink-2">Uraian tugas kerja lembur</p><p>{{ $lembur->uraian }}</p></div>
                </div>
            </x-ui.card>

            <x-ui.card judul="Jadwal lembur" :padat="true" class="overflow-hidden">
                <x-ui.table :kepala="['No', 'Tanggal Lembur', 'Mulai', 'Selesai']">
                    @foreach ($lembur->jadwal as $j)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ Format::tanggalHari($j->tanggal) }}</td>
                            <td>{{ $j->jamMulai() }}</td>
                            <td>{{ $j->jamSelesai() }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>

            <section class="kartu flex flex-wrap items-center gap-5 p-5">
                <a href="{{ route('spl.show', $lembur) }}" class="block h-[210px] w-[148px] shrink-0 overflow-hidden rounded-chip border border-line" aria-label="Lihat Surat Perintah Lembur">
                    <div class="pointer-events-none" style="zoom: .1864"><x-spl.letter :lembur="$lembur" :kaki-surat="false" class="!shadow-none" /></div>
                </a>
                <div class="min-w-[260px] flex-1">
                    <h2 class="text-h3 !font-bold">Pratinjau Surat Perintah Lembur</h2>
                    <p class="mt-1 text-ink-2">Dokumen A4 terisi dari data pengajuan. Nama Manager HRD dan area tanda tangan dikosongkan.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-ui.button :href="route('spl.show', $lembur)" ikon="eye">Lihat Dokumen</x-ui.button>
                        <x-ui.button varian="sekunder" :href="route('spl.show', [$lembur, 'cetak' => 1])" ikon="printer">Cetak</x-ui.button>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-4">
            <x-ui.card judul="Riwayat persetujuan">
                <x-ui.timeline :langkah="$langkah" />
            </x-ui.card>

            @if ($catatan)
                <x-ui.card judul="Catatan pengajuan"><p class="text-ink-2">Dari karyawan: {{ $catatan }}</p></x-ui.card>
            @endif

            <x-ui.alert>Urutan persetujuan bawaan: Karyawan → PIC → HR, dapat diubah pada Pengaturan.</x-ui.alert>
        </div>
    </div>

    @if ($bisaPutuskan)
        <x-admin.keputusan :pengajuan="$lembur" :aksi-url="route('admin.lembur.putuskan', $lembur)" :konteks="$konteks" jenis-label="lembur"
            :ringkasan="['No Pengajuan' => $lembur->no_pengajuan, 'Karyawan' => $k->nama.' ('.$k->nik.')', 'No PO' => $lembur->no_po, 'Tanggal' => $lembur->rentangTanggal().' ('.$lembur->jadwal->count().' jadwal)', 'Jam · Jenis hari' => $lembur->rentangJam().' · '.$lembur->jenis_hari->label()]" />
    @endif
</x-layout.admin>
