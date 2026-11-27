@php($fmt = fn ($n) => \App\Support\Format::jamDesimal($n))

<x-layout.admin judul="Rekapitulasi dan Laporan">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" ini="Rekapitulasi dan Laporan" />
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">Rekapitulasi dan Laporan</h1>
            <p class="text-ink-2">Jam lembur dari SPL berstatus disetujui. Hari izin, sakit, dan cuti yang disetujui.</p>
        </div>
        <x-ui.button varian="sekunder" ikon="download" :href="route('admin.rekap.ekspor', ['bulan' => $bulan])">Ekspor Excel</x-ui.button>
    </div>

    <form method="get" class="mb-4 w-[220px]">
        <x-ui.input label="Bulan" name="bulan" type="month" :nilai="$bulan" onchange="this.form.requestSubmit()" />
    </form>

    <section class="kartu overflow-hidden">
        <x-ui.table :kepala="['NIK', 'Nama', 'Departemen', 'Hari Hadir', 'Terlambat', 'Jam Lembur', 'Izin', 'Sakit', 'Cuti']">
            @foreach ($baris as $b)
                <tr>
                    <td class="whitespace-nowrap">{{ $b['nik'] }}</td>
                    <td class="font-semibold whitespace-nowrap text-navy">{{ $b['nama'] }}</td>
                    <td class="whitespace-nowrap">{{ $b['departemen'] }}</td>
                    <td>{{ $b['hari_hadir'] }}</td>
                    <td>{{ $b['hari_terlambat'] }}</td>
                    <td>{{ $fmt($b['jam_lembur']) }}</td>
                    <td>{{ $b['hari_izin'] }}</td>
                    <td>{{ $b['hari_sakit'] }}</td>
                    <td>{{ $b['hari_cuti'] }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    @if (auth()->user()->isHr())<x-ui.alert class="mt-4">Data yang sama tersedia untuk payroll lewat <code>GET /api/v1/rekap?bulan={{ $bulan }}</code> dengan header <code>X-API-Key</code>. Kunci diatur pada berkas <code>.env</code> server.</x-ui.alert>@endif
</x-layout.admin>
