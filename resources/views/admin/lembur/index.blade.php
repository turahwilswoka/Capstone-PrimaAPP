@php
    use App\Enums\JenisHari;
    use App\Support\Format;
    $hr = auth()->user()->isHr();
    $judul = $hr ? 'Pengajuan Lembur' : 'Persetujuan Lembur';
    [$awal, $akhir] = $rentang;
@endphp

<x-layout.admin :judul="$judul">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" :ini="$judul" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">{{ $judul }}</h1>
            <p class="text-ink-2">Periksa pengajuan dan putuskan. Tab {{ $hr ? 'Menunggu HR' : 'Menunggu PIC' }} adalah antrean utama.</p>
        </div>
        <x-ui.button varian="sekunder" ikon="download" :href="route('admin.lembur.ekspor', request()->query())">Ekspor CSV</x-ui.button>
    </div>

    <x-admin.tab-status :jumlah="$jumlah" rute="admin.lembur.index" />

    <form method="get" class="my-4 flex flex-wrap items-end gap-3" data-filter>
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
        <x-ui.date label="Diajukan dari" name="dari" :nilai="$awal" class="w-[190px]" @change="$el.closest('form').requestSubmit()" />
        <x-ui.date label="Sampai" name="sampai" :nilai="$akhir" class="w-[190px]" @change="$el.closest('form').requestSubmit()" />
        <x-ui.select label="Departemen" name="departemen" kosong="Semua" :nilai="request('departemen')" :pilihan="$departemen->combine($departemen)" class="!w-[190px]" onchange="this.form.requestSubmit()" />
        <x-ui.select label="Jenis hari" name="jenis_hari" kosong="Semua" :nilai="request('jenis_hari')" :pilihan="collect(JenisHari::cases())->mapWithKeys(fn ($j) => [$j->value => $j->label()])" class="!w-[170px]" onchange="this.form.requestSubmit()" />
        <a href="{{ route('admin.lembur.index') }}" class="tautan flex min-h-11 items-center">Atur ulang filter</a>
    </form>

    <section class="kartu overflow-hidden">
        @if ($daftar->isEmpty())
            <x-ui.empty teks="Tidak ada pengajuan lembur yang cocok dengan filter ini." aksi="Atur ulang filter" :href="route('admin.lembur.index')" />
        @else
            <x-ui.table class="tabel-padat" :kepala="['No Pengajuan', 'Nama Karyawan', 'No PO', 'Lokasi Kerja', 'Tanggal Lembur', 'Jam', 'Diajukan', 'Status', 'Aksi']">
                @foreach ($daftar as $l)
                    <tr>
                        <td class="font-bold whitespace-nowrap text-navy">
                            {{ $l->no_pengajuan }}
                            @if ($l->is_dadakan)<x-ui.badge warna="info" ikon="zap" class="mt-1 flex w-fit">Dadakan</x-ui.badge>@endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-info-tint text-label font-bold text-blue">{{ $l->karyawan->inisial() }}</span>
                                <div class="whitespace-nowrap"><p class="font-semibold text-navy">{{ $l->karyawan->nama }}</p><p class="text-caption text-ink-2">{{ $l->karyawan->nik }}</p></div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">{{ $l->no_po }}</td>
                        <td class="whitespace-nowrap">{{ $l->lokasi->nama }}</td>
                        <td class="whitespace-nowrap">{{ $l->rentangTanggal() }}</td>
                        <td class="whitespace-nowrap">{{ $l->rentangJam() }}</td>
                        <td class="whitespace-nowrap">{{ $l->diajukan_pada ? Format::tanggal($l->diajukan_pada) : '-' }}</td>
                        <td><x-ui.badge :status="$l->status" /></td>
                        <td><x-ui.button varian="sekunder" :href="route('admin.lembur.show', $l)" class="!min-h-9 !py-1.5">Detail</x-ui.button></td>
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
