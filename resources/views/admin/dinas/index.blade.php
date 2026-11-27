@php
    use App\Support\Format;
    $hr = auth()->user()->isHr();
    $judul = $hr ? 'Dinas Luar' : 'Pengajuan Dinas Luar';
@endphp

<x-layout.admin :judul="$judul" :cari-di="route('admin.dinas.index')" cari-petunjuk="Cari karyawan, tujuan, atau nomor">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" :ini="$judul" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">{{ $judul }}</h1>
            <p class="max-w-[640px] text-ink-2">
                @if ($hr)
                    Dinas luar harus disetujui HR sebelum QR diterbitkan. Dinas luar untuk PIC dapat diajukan HR langsung dan otomatis disetujui.
                @else
                    Ajukan dinas luar anggota tim lebih dulu. Setelah HR menyetujui, terbitkan QR di menu QR Dinas Luar.
                @endif
            </p>
        </div>
        @if ($bisaMengajukan)
            <x-ui.button :href="route('admin.dinas.create')" ikon="plus">Ajukan Dinas Luar</x-ui.button>
        @endif
    </div>

    <x-admin.tab-status :jumlah="$jumlah" rute="admin.dinas.index" :tanpa-pic="true" />

    <section class="kartu mt-4 overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Belum ada pengajuan dinas luar pada filter ini." ikon="plane" :aksi="$bisaMengajukan ? 'Ajukan Dinas Luar' : null" :href="route('admin.dinas.create')" />
        @else
            <x-ui.table :kepala="['No Pengajuan', 'Karyawan', 'Tujuan', 'Periode', 'Diajukan oleh', 'Status', 'QR', 'Aksi']">
                @foreach ($daftar as $d)
                    @php($qrAktif = $d->qr->first(fn ($q) => $q->status === 'aktif'))
                    <tr>
                        <td class="font-bold whitespace-nowrap text-navy">{{ $d->no_pengajuan }}</td>
                        <td class="whitespace-nowrap"><p class="font-semibold text-navy">{{ $d->karyawan->nama }}</p><p class="text-caption text-ink-2">{{ $d->karyawan->nik }}</p></td>
                        <td>{{ $d->tujuanLengkap() }}</td>
                        <td class="whitespace-nowrap">{{ $d->rentangTanggal() }}</td>
                        <td class="whitespace-nowrap">{{ $d->pengaju->nama }}</td>
                        <td><x-ui.badge :status="$d->status" /></td>
                        <td class="whitespace-nowrap">
                            @if ($qrAktif)
                                <x-ui.badge :status="$qrAktif->statusTurunan()" />
                            @elseif ($d->status === \App\Enums\StatusPengajuan::Disetujui && ! $d->sudahBerakhir())
                                <span class="text-ink-2">Belum diterbitkan</span>
                            @else
                                <span class="text-ink-2">-</span>
                            @endif
                        </td>
                        <td><x-ui.button varian="sekunder" :href="route('admin.dinas.show', $d)" class="!min-h-9 !py-1.5">Detail</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-ink-2">Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} pengajuan</p>
        {{ $daftar->links() }}
    </div>
</x-layout.admin>
