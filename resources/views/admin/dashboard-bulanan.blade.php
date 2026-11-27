@php
    use App\Support\Format;
    $ringkas = $bulanan['ringkas'];
    $bulan = $bulanan['bulan'];
    $desimal = fn ($angka) => str_replace('.', ',', (string) $angka);
    $adaData = collect($bulanan['harian'])->sum('hadir') > 0;
    $urlBulan = fn (string $b) => route('admin.dashboard', ['periode' => $periode, 'bulan' => $b]);
    $tombolBulan = 'flex size-11 shrink-0 items-center justify-center rounded-ctl border border-[#C9D4E2] bg-surface transition-colors duration-150 hover:bg-page';
@endphp

<section class="kartu mt-4 p-5" aria-labelledby="judul-bulanan">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="judul-bulanan" class="text-h3 !font-bold">Presensi per bulan</h2>
            <p class="text-label !font-normal text-ink-2">
                {{ $bulan->locale('id')->translatedFormat('F Y') }} · {{ $ringkas['hariKerja'] }} hari kerja berjalan · {{ $bulanan['jumlahTim'] }} {{ auth()->user()->isHr() ? 'karyawan' : 'anggota tim' }} aktif
            </p>
        </div>

        <form method="get" class="flex items-center gap-1.5" aria-label="Pilih bulan">
            <input type="hidden" name="periode" value="{{ $periode }}">
            <a href="{{ $urlBulan($bulanan['sebelumnya']) }}" class="{{ $tombolBulan }}" aria-label="Bulan sebelumnya">@svg('lucide-chevron-left', 'size-5')</a>
            <label for="bulan" class="sr-only">Bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" max="{{ now()->format('Y-m') }}" class="kontrol !w-[172px]" onchange="this.form.requestSubmit()">
            @if ($bulanan['berikutnya'])
                <a href="{{ $urlBulan($bulanan['berikutnya']) }}" class="{{ $tombolBulan }}" aria-label="Bulan berikutnya">@svg('lucide-chevron-right', 'size-5')</a>
            @else
                <span class="{{ $tombolBulan }} opacity-40" aria-hidden="true">@svg('lucide-chevron-right', 'size-5')</span>
            @endif
        </form>
    </div>

    <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            ['Hadir (orang-hari)', number_format($ringkas['hadir'], 0, ',', '.'), 'Presensi masuk sebulan'],
            ['Rata-rata hadir per hari', $desimal($ringkas['rataRata']), 'Dari '.$bulanan['jumlahTim'].' karyawan'],
            ['Tingkat kehadiran', $desimal($ringkas['tingkat']).'%', 'Terhadap hari kerja berjalan'],
            ['Terlambat', number_format($ringkas['terlambat'], 0, ',', '.'), $ringkas['hadir'] ? $desimal(round($ringkas['terlambat'] / $ringkas['hadir'] * 100, 1)).'% dari yang hadir' : 'Belum ada presensi'],
            ['Presensi dinas luar', number_format($ringkas['dinas'], 0, ',', '.'), 'Memakai QR dinas'],
        ] as [$label, $nilai, $sub])
            <div class="rounded-ctl bg-page p-3">
                <dt class="text-label !font-normal text-ink-2">{{ $label }}</dt>
                <dd class="text-h1 leading-8 text-navy">{{ $nilai }}</dd>
                <dd class="truncate text-caption text-ink-2">{{ $sub }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-5 grid gap-6 xl:grid-cols-[1.9fr_1fr]">
        <div class="min-w-0">
            <h3 class="mb-2 font-semibold text-navy">Kehadiran harian</h3>
            @if (empty($bulanan['harian']))
                <x-ui.empty teks="Belum ada hari kerja yang berjalan pada bulan ini." ikon="calendar" />
            @else
                <div class="overflow-x-auto pb-1">
                    <div class="flex h-[290px] min-w-[560px] items-end gap-1.5 border-b border-[#C9D4E2] px-1" role="img"
                         aria-label="Grafik kehadiran harian {{ $bulan->locale('id')->translatedFormat('F Y') }}: {{ $ringkas['hadir'] }} presensi masuk, {{ $ringkas['terlambat'] }} terlambat">
                        @foreach ($bulanan['harian'] as $h)
                            <div class="flex h-full flex-1 flex-col justify-end" title="{{ Format::tanggalHari($h['tanggal']) }}: {{ $h['hadir'] }} hadir, {{ $h['terlambat'] }} terlambat">
                                <div class="flex h-full flex-col justify-end overflow-hidden rounded-t-[4px] bg-[#EDF0F5]">
                                    <span class="block bg-warn" style="height: {{ round($h['persenTerlambat'], 1) }}%"></span>
                                    <span class="block bg-blue" style="height: {{ round($h['persenTepat'], 1) }}%"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex min-w-[560px] gap-1.5 px-1 pt-1.5" aria-hidden="true">
                        @foreach ($bulanan['harian'] as $h)
                            <span class="flex-1 text-center text-[11px] leading-[14px] text-ink-2 {{ $h['tanggal']->isToday() ? 'font-bold !text-navy' : '' }}">{{ $h['tanggal']->format('j') }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-label !font-normal text-ink-2">
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-blue"></span>Tepat waktu</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-warn"></span>Terlambat</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-[#EDF0F5] ring-1 ring-[#C9D4E2]"></span>Belum presensi atau izin</span>
                </div>
                @unless ($adaData)
                    <p class="mt-2 text-ink-2">Belum ada presensi masuk yang tercatat pada bulan ini.</p>
                @endunless

                <table class="sr-only">
                    <caption>Presensi masuk per hari kerja, {{ $bulan->locale('id')->translatedFormat('F Y') }}</caption>
                    <thead><tr><th>Tanggal</th><th>Hadir</th><th>Terlambat</th></tr></thead>
                    <tbody>
                        @foreach ($bulanan['harian'] as $h)
                            <tr><td>{{ Format::tanggalHari($h['tanggal']) }}</td><td>{{ $h['hadir'] }}</td><td>{{ $h['terlambat'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="min-w-0">
            <h3 class="mb-2 font-semibold text-navy">Tingkat kehadiran 6 bulan terakhir</h3>
            <ul class="space-y-1">
                @foreach (array_reverse($bulanan['tren']) as $t)
                    <li>
                        <a href="{{ $urlBulan($t['bulan']->format('Y-m')) }}" class="block rounded-ctl p-2 transition-colors duration-150 hover:bg-page" @if ($t['dipilih']) aria-current="true" @endif>
                            <span class="flex justify-between {{ $t['dipilih'] ? 'font-semibold text-navy' : '' }}">
                                <span>{{ $t['bulan']->locale('id')->translatedFormat('M Y') }}</span>
                                <strong>{{ $desimal($t['tingkat']) }}%</strong>
                            </span>
                            <span class="mt-1 block h-2.5 overflow-hidden rounded-full bg-[#EDF0F5]">
                                <span class="block h-full rounded-full {{ $t['dipilih'] ? 'bg-navy' : 'bg-blue-accent' }}" style="width: {{ $t['tingkat'] }}%"></span>
                            </span>
                            <span class="mt-0.5 block text-caption text-ink-2">{{ number_format($t['hadir'], 0, ',', '.') }} orang-hari · {{ $t['terlambat'] }} terlambat</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 text-caption text-ink-2">Dihitung terhadap jumlah karyawan aktif saat ini dan hari kerja Senin sampai Jumat, tanpa kalender libur.</p>
        </div>
    </div>
</section>
