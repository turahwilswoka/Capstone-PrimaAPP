@php
    use App\Enums\Keputusan;
    use App\Enums\StatusPengajuan;
    use App\Support\Format;
    $pengguna = auth()->user();
    $hr = $pengguna->isHr();
    $k = $dinas->karyawan;
    $bisaPutuskan = $pengguna->can('putuskan', $dinas);
    $bisaUbah = $pengguna->can('ubah', $dinas);
    $bisaTerbitkan = $pengguna->can('terbitkanQr', $dinas) && ! $dinas->sudahBerakhir() && ! $qrAktif;
    $revisi = $dinas->riwayat->where('keputusan', Keputusan::Dikembalikan)->last();
    $disetujui = $dinas->status === StatusPengajuan::Disetujui;
@endphp

<x-layout.admin :judul="$dinas->no_pengajuan" :cari-di="route('admin.dinas.index')" cari-petunjuk="Cari karyawan, tujuan, atau nomor">
    <x-admin.remah :induk="$hr ? 'Dinas Luar' : 'Pengajuan Dinas Luar'" :induk-url="route('admin.dinas.index')" :ini="$dinas->no_pengajuan" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] leading-9 font-bold">{{ $dinas->no_pengajuan }}</h1>
            <x-ui.badge warna="info" ikon="plane">Dinas {{ $dinas->jenis_tujuan->label() }}</x-ui.badge>
            <x-ui.badge :status="$dinas->status" />
        </div>
        @if ($bisaPutuskan)
            <x-admin.tombol-keputusan />
        @elseif ($bisaUbah)
            <x-ui.button :href="route('admin.dinas.edit', $dinas)" ikon="pencil">Revisi dan Kirim Ulang</x-ui.button>
        @endif
    </div>

    @if ($dinas->status === StatusPengajuan::Dikembalikan && $revisi && $bisaUbah)
        <x-ui.alert ikon="undo-2" class="mb-4"><strong>Catatan revisi HR:</strong> {{ $revisi->catatan }}</x-ui.alert>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-[1.6fr_1fr]">
        <div class="space-y-4">
            <x-ui.card judul="Informasi dinas luar">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-3">
                    @foreach (['Karyawan' => $k->nama, 'NIK' => $k->nik, 'Departemen' => $k->departemen, 'Jabatan' => $k->jabatan, 'Tujuan' => $dinas->tujuanLengkap(), 'Periode' => $dinas->rentangTanggal().' ('.$dinas->jumlahHari().' hari)', 'Diajukan oleh' => $dinas->pengaju->nama.' ('.$dinas->pengaju->labelPeran().')', 'Diajukan pada' => $dinas->diajukan_pada ? Format::waktu($dinas->diajukan_pada) : '-'] as $label => $isi)
                        <div><dt class="text-label !font-normal text-ink-2">{{ $label }}</dt><dd class="font-semibold text-navy">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-3 border-t border-line pt-3">
                    <p class="text-label !font-normal text-ink-2">Keperluan</p>
                    <p>{{ $dinas->keperluan }}</p>
                </div>
            </x-ui.card>

            @if ($disetujui)
                @if ($qrAktif && $svg)
                    <x-admin.qr-kartu :qr="$qrAktif" :svg="$svg" />
                @elseif ($qrAktif)
                    <x-ui.card judul="QR dinas luar">
                        <p class="text-ink-2">QR {{ $qrAktif->kode }} sudah diterbitkan oleh {{ $qrAktif->pembuat->nama }}. Hanya penerbitnya (dan HR) yang dapat mengelolanya.</p>
                    </x-ui.card>
                @elseif ($bisaTerbitkan)
                    <x-ui.card judul="QR dinas luar">
                        <p class="mb-3 text-ink-2">Dinas luar ini sudah disetujui HR. Terbitkan QR agar {{ $k->nama }} dapat mengunduhnya dan melakukan presensi saat dinas.</p>
                        <form method="post" action="{{ route('admin.qr.store') }}">
                            @csrf
                            <input type="hidden" name="id_dinas" value="{{ $dinas->getKey() }}">
                            <input type="hidden" name="asal" value="dinas">
                            <x-ui.button type="submit" ikon="qr-code">Terbitkan QR</x-ui.button>
                        </form>
                        @error('id_dinas')<p class="mt-2 text-label text-bad-ink">{{ $message }}</p>@enderror
                    </x-ui.card>
                @else
                    <x-ui.card judul="QR dinas luar">
                        <p class="text-ink-2">
                            {{ $dinas->sudahBerakhir() ? 'Periode dinas luar ini sudah berakhir, QR tidak dapat diterbitkan.' : 'QR belum diterbitkan. Atasan langsung karyawan menerbitkannya dari menu QR Dinas Luar.' }}
                        </p>
                    </x-ui.card>
                @endif

                @if ($dinas->qr->count() > 1 || ($dinas->qr->count() === 1 && ! $qrAktif))
                    <x-ui.card judul="Riwayat QR" :padat="true" class="overflow-hidden">
                        <x-ui.table :kepala="['Kode', 'Diterbitkan oleh', 'Status']">
                            @foreach ($dinas->qr as $q)
                                <tr>
                                    <td class="font-bold text-navy">{{ $q->kode }}</td>
                                    <td>{{ $q->pembuat->nama }}</td>
                                    <td><x-ui.badge :status="$q->statusTurunan()" /></td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </x-ui.card>
                @endif
            @endif
        </div>

        <div class="space-y-4">
            <x-ui.card judul="Riwayat persetujuan">
                <x-ui.timeline :langkah="$langkah" />
            </x-ui.card>
            <x-ui.alert>Dinas luar harus diketahui dan disetujui HR lebih dulu. Hanya setelah itu QR dinas dapat diterbitkan, dan presensi dinas memakai QR tersebut ditambah verifikasi wajah.</x-ui.alert>
        </div>
    </div>

    @if ($bisaPutuskan)
        <x-admin.keputusan :pengajuan="$dinas" :aksi-url="route('admin.dinas.putuskan', $dinas)" :konteks="$dinas->no_pengajuan.' · '.$k->nama.' · '.$dinas->tujuan" jenis-label="dinas luar"
            tambahan-setuju="Setelah itu atasan karyawan dapat menerbitkan QR dinas."
            :ringkasan="['No Pengajuan' => $dinas->no_pengajuan, 'Karyawan' => $k->nama.' ('.$k->nik.')', 'Tujuan' => $dinas->tujuanLengkap(), 'Periode' => $dinas->rentangTanggal().' ('.$dinas->jumlahHari().' hari)', 'Diajukan oleh' => $dinas->pengaju->nama]" />
    @endif
</x-layout.admin>
