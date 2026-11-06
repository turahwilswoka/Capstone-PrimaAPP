@php
    use App\Enums\JenisTujuan;
    use App\Support\Format;
    $jenisTerpilih = old('jenis_tujuan', 'luar_kota');
@endphp

<x-layout.admin judul="QR Dinas Luar" :cari-di="route('admin.qr.index')" cari-petunjuk="Cari karyawan atau tujuan">
    <div class="tanpa-cetak">
        <x-admin.remah induk="Tim Saya" :induk-url="route('admin.tim')" ini="QR Dinas Luar" />
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[28px] leading-9 font-bold">QR Dinas Luar</h1>
            <x-ui.button ikon="plus" onclick="document.getElementById('id_karyawan').focus()">Buat QR Baru</x-ui.button>
        </div>
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-[1.1fr_1fr]">
        <form method="post" action="{{ route('admin.qr.store') }}" class="kartu tanpa-cetak space-y-3 p-5">
            @csrf
            <h2 class="text-h3 !font-bold">Buat QR dinas luar</h2>
            <x-ui.select label="Karyawan" name="id_karyawan" :wajib="true" kosong="Pilih karyawan" :pilihan="$bawahan->mapWithKeys(fn ($k) => [$k->id_karyawan => $k->nama.' ('.$k->nik.')'])" required />
            <fieldset>
                <legend class="mb-1 text-label font-semibold">Jenis tujuan <span class="text-bad-ink" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (JenisTujuan::cases() as $j)
                        <x-ui.radio-card name="jenis_tujuan" :nilai="$j->value" :label="ucfirst($j->label())" :terpilih="$jenisTerpilih === $j->value" />
                    @endforeach
                </div>
            </fieldset>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.input label="Tujuan" name="tujuan" :wajib="true" placeholder="Surabaya, Jawa Timur" required />
                <x-ui.input label="Keperluan" name="keperluan" :wajib="true" placeholder="Kunjungan pelanggan" required />
                <x-ui.date label="Berlaku mulai" name="berlaku_mulai" :wajib="true" />
                <x-ui.date label="Berlaku sampai" name="berlaku_sampai" :wajib="true" />
            </div>
            <x-ui.alert>QR hanya berlaku untuk karyawan dan periode di atas. QR dapat dicabut kapan saja. Presensi tetap memerlukan verifikasi wajah.</x-ui.alert>
            <div class="flex justify-end gap-2">
                <x-ui.button type="reset" varian="sekunder">Batal</x-ui.button>
                <x-ui.button type="submit" ikon="qr-code">Buat QR</x-ui.button>
            </div>
        </form>

        <section class="kartu area-cetak-qr p-5">
            @if ($baru)
                @php($qr = $baru['qr'])
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-h3 !font-bold">QR berhasil dibuat</h2>
                    <x-ui.badge warna="ok" ikon="check">Siap dipakai</x-ui.badge>
                </div>
                <div class="grid gap-4 sm:grid-cols-[auto_1fr]">
                    <div>
                        <div id="gambar-qr" class="w-[200px] rounded-card border border-line p-2 [&_svg]:h-auto [&_svg]:w-full" aria-label="QR dinas {{ $qr->kode }}" role="img">{!! $baru['svg'] !!}</div>
                        <p class="mt-1 text-center text-caption text-ink-2">Hanya tampil sekali</p>
                    </div>
                    <dl>
                        <div class="baris-data"><dt>Kode</dt><dd>{{ $qr->kode }}</dd></div>
                        <div class="baris-data"><dt>Karyawan</dt><dd>{{ $qr->karyawan->nama }}</dd></div>
                        <div class="baris-data"><dt>Tujuan</dt><dd>{{ $qr->tujuanLengkap() }}</dd></div>
                        <div class="baris-data"><dt>Periode</dt><dd>{{ Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai) }}</dd></div>
                        <div class="baris-data"><dt>Dibuat oleh</dt><dd>{{ $qr->pembuat->nama }} (PIC)</dd></div>
                        <div class="baris-data"><dt>Status</dt><dd>{{ $qr->statusTurunan()->label() }}</dd></div>
                    </dl>
                </div>
                <div class="tanpa-cetak mt-4 flex flex-wrap gap-2">
                    <x-ui.button varian="sekunder" ikon="download" onclick="unduhQrPng(document.querySelector('#gambar-qr svg'), '{{ $qr->kode }}.png')">Unduh PNG</x-ui.button>
                    <x-ui.button varian="sekunder" ikon="printer" data-cetak>Cetak</x-ui.button>
                    <x-ui.button ikon="send" onclick="kirimQr('{{ route('admin.qr.kirim', $qr, false) }}')">Kirim ke karyawan</x-ui.button>
                </div>
            @else
                <h2 class="mb-1 text-h3 !font-bold">QR berhasil dibuat</h2>
                <x-ui.empty teks="Belum ada QR baru. QR tampil di sini satu kali setelah dibuat, karena token tidak disimpan." ikon="qr-code" />
            @endif
        </section>
    </div>

    <x-ui.card judul="QR aktif dan riwayat" :padat="true" class="tanpa-cetak mt-4 overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Belum ada QR dinas luar." ikon="qr-code" />
        @else
            <x-ui.table :kepala="['Kode', 'Karyawan', 'Tujuan', 'Periode', 'Status', 'Aksi']">
                @foreach ($daftar as $qr)
                    @php($status = $qr->statusTurunan())
                    <tr>
                        <td class="font-bold whitespace-nowrap text-navy">{{ $qr->kode }}</td>
                        <td class="whitespace-nowrap">{{ $qr->karyawan->nama }}</td>
                        <td>{{ $qr->tujuanLengkap() }}</td>
                        <td class="whitespace-nowrap">{{ Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai) }}</td>
                        <td><x-ui.badge :status="$status" /></td>
                        <td>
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
                            @else
                                <span class="text-ink-2">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    <div class="tanpa-cetak mt-4">{{ $daftar->links() }}</div>
</x-layout.admin>
