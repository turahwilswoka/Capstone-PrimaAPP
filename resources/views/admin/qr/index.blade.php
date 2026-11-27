@php
    use App\Support\Format;
    $hr = auth()->user()->isHr();
@endphp

<x-layout.admin judul="QR Dinas Luar" :cari-di="route('admin.qr.index')" cari-petunjuk="Cari karyawan, kode, atau tujuan">
    <div class="tanpa-cetak">
        <x-admin.remah :induk="$hr ? 'Dashboard' : 'Tim Saya'" :induk-url="$hr ? route('admin.dashboard') : route('admin.tim')" ini="QR Dinas Luar" />
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[28px] leading-9 font-bold">QR Dinas Luar</h1>
            <x-ui.button :href="route('admin.dinas.create')" ikon="plus">Ajukan Dinas Luar</x-ui.button>
        </div>
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-[1.1fr_1fr]">
        <form method="post" action="{{ route('admin.qr.store') }}" class="kartu tanpa-cetak space-y-3 p-5">
            @csrf
            <input type="hidden" name="asal" value="qr">
            <h2 class="text-h3 !font-bold">Terbitkan QR dinas luar</h2>

            @if ($siapDiterbitkan->isEmpty())
                <x-ui.empty ikon="plane" teks="Belum ada dinas luar yang disetujui HR dan menunggu QR. Ajukan dinas luar lebih dulu, lalu terbitkan QR setelah disetujui." aksi="Ajukan Dinas Luar" :href="route('admin.dinas.create')" />
            @else
                <x-ui.select label="Dinas luar yang sudah disetujui" name="id_dinas" :wajib="true" kosong="Pilih dinas luar"
                    :pilihan="$siapDiterbitkan->mapWithKeys(fn ($d) => [$d->id_dinas => $d->no_pengajuan.' · '.$d->karyawan->nama.' · '.$d->tujuan.' ('.$d->rentangTanggal().')'])" />
                <x-ui.alert>QR hanya berlaku untuk karyawan dan periode dinas luar yang disetujui HR. QR dapat dicabut kapan saja. Presensi tetap memerlukan verifikasi wajah.</x-ui.alert>
                <div class="flex justify-end">
                    <x-ui.button type="submit" ikon="qr-code">Buat QR</x-ui.button>
                </div>
            @endif
        </form>

        @if ($terpilih)
            <x-admin.qr-kartu :qr="$terpilih" :svg="$svg" :judul="$svg ? 'QR dinas luar' : 'Detail QR'" />
        @else
            <section class="kartu p-5">
                <h2 class="mb-1 text-h3 !font-bold">QR dinas luar</h2>
                <x-ui.empty teks="Pilih Lihat pada daftar di bawah, atau terbitkan QR baru. QR yang masih berlaku dapat ditampilkan ulang dan diunduh karyawan." ikon="qr-code" />
            </section>
        @endif
    </div>

    <x-ui.card :judul="$hr ? 'Semua QR dan riwayat' : 'QR aktif dan riwayat'" :padat="true" class="tanpa-cetak mt-4 overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Belum ada QR dinas luar." ikon="qr-code" />
        @else
            <x-ui.table :kepala="array_values(array_filter(['Kode', 'Karyawan', 'Tujuan', 'Periode', $hr ? 'Diterbitkan oleh' : null, 'Status', 'Aksi']))">
                @foreach ($daftar as $qr)
                    @php($status = $qr->statusTurunan())
                    <tr>
                        <td class="font-bold whitespace-nowrap text-navy">{{ $qr->kode }}</td>
                        <td class="whitespace-nowrap">{{ $qr->karyawan->nama }}</td>
                        <td>{{ $qr->tujuanLengkap() }}</td>
                        <td class="whitespace-nowrap">{{ Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai) }}</td>
                        @if ($hr)<td class="whitespace-nowrap">{{ $qr->pembuat?->nama }}</td>@endif
                        <td><x-ui.badge :status="$status" /></td>
                        <td>
                            <div class="flex gap-2">
                                <x-ui.button varian="sekunder" :href="route('admin.qr.index', ['qr' => $qr->id_qr])" class="!min-h-9 !py-1.5">Lihat</x-ui.button>
                                @if ($status->dapatDicabut())
                                    <x-ui.button varian="sekunder" class="!min-h-9 !py-1.5" data-buka-dialog="cabut-{{ $qr->id_qr }}">Cabut</x-ui.button>
                                    <x-ui.dialog id="cabut-{{ $qr->id_qr }}" judul="Cabut QR {{ $qr->kode }}?" ikon="x" warna="bad">
                                        <p class="mb-4 text-ink-2">{{ $qr->karyawan->nama }} tidak dapat lagi presensi dinas luar dengan QR ini. Tindakan ini tidak dapat dibatalkan.</p>
                                        <form method="post" action="{{ route('admin.qr.cabut', $qr) }}" class="flex justify-end gap-2">
                                            @csrf
                                            <x-ui.button varian="sekunder" data-tutup-dialog data-fokus-awal>Batal</x-ui.button>
                                            <x-ui.button type="submit" varian="bahaya">Cabut QR</x-ui.button>
                                        </form>
                                    </x-ui.dialog>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    <div class="tanpa-cetak mt-4">{{ $daftar->links() }}</div>
</x-layout.admin>
