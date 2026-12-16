@php
    use App\Enums\JenisIzin;
    use App\Support\Format;
    $hr = auth()->user()->isHr();
    $judul = $hr ? 'Pengajuan Izin dan Cuti' : 'Persetujuan Izin dan Cuti';
    [$awal, $akhir] = $rentang;
@endphp

<x-layout.admin :judul="$judul" :cari-di="route('admin.izin.index')" cari-petunjuk="Cari karyawan, NIK, atau nomor">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" :ini="$judul" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">{{ $judul }}</h1>
            <p class="text-ink-2">Tinjau alasan dan bukti, lalu putuskan.</p>
        </div>
        <x-ui.button varian="sekunder" ikon="download" :href="route('admin.izin.ekspor', request()->query())">Ekspor CSV</x-ui.button>
    </div>

    <x-admin.tab-status :jumlah="$jumlah" rute="admin.izin.index" />

    <form method="get" class="my-4 flex flex-wrap items-end gap-3">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
        <x-ui.date label="Diajukan dari" name="dari" :nilai="$awal" class="w-[190px]" @change="$el.closest('form').requestSubmit()" />
        <x-ui.date label="Sampai" name="sampai" :nilai="$akhir" class="w-[190px]" @change="$el.closest('form').requestSubmit()" />
        <x-ui.select label="Departemen" name="departemen" kosong="Semua" :nilai="request('departemen')" :pilihan="$departemen->combine($departemen)" class="!w-[190px]" onchange="this.form.requestSubmit()" />
        <x-ui.select label="Jenis" name="jenis" kosong="Semua" :nilai="request('jenis')" :pilihan="collect(JenisIzin::cases())->mapWithKeys(fn ($j) => [$j->value => $j->label()])" class="!w-[150px]" onchange="this.form.requestSubmit()" />
        <a href="{{ route('admin.izin.index') }}" class="tautan flex min-h-11 items-center">Atur ulang filter</a>
    </form>

    <section class="kartu overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Tidak ada pengajuan yang cocok dengan filter ini." aksi="Atur ulang filter" :href="route('admin.izin.index')" ikon="calendar" />
        @else
            <x-ui.table :kepala="['No Pengajuan', 'Nama Karyawan', 'Jenis', 'Periode', 'Durasi', 'Bukti', 'Diajukan', 'Status', 'Aksi']">
                @foreach ($daftar as $i)
                    <tr>
                        <td class="font-bold whitespace-nowrap text-navy">{{ $i->no_pengajuan }}</td>
                        <td class="whitespace-nowrap"><p class="font-semibold text-navy">{{ $i->karyawan->nama }}</p><p class="text-caption text-ink-2">{{ $i->karyawan->nik }}</p></td>
                        <td>{{ $i->jenis->label() }}</td>
                        <td class="whitespace-nowrap">{{ $i->rentangTanggal() }}</td>
                        <td class="whitespace-nowrap">{{ $i->jumlahHari() }} hari</td>
                        <td class="whitespace-nowrap">{{ $i->bukti_count }} berkas</td>
                        <td class="whitespace-nowrap">{{ $i->diajukan_pada ? Format::tanggal($i->diajukan_pada) : '-' }}</td>
                        <td><x-ui.badge :status="$i->status" /></td>
                        <td><x-ui.button varian="sekunder" :href="route('admin.izin.show', $i)" class="!min-h-9 !py-1.5">Detail</x-ui.button></td>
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
