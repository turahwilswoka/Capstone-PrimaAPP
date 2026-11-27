@php
    use App\Enums\Keputusan;
    use App\Enums\StatusPengajuan as Status;
    use App\Support\Format;
    $hr = auth()->user()->isHr();
    $tahapLabel = $hr ? 'HR' : 'PIC';
    $maksHadir = max(1, $totalKaryawan);
    $maksStatus = max(1, $perStatus->max('jumlah'));
    $warnaBatang = ['warn' => 'bg-warn', 'ok' => 'bg-ok', 'bad' => 'bg-bad', 'info' => 'bg-info'];
    $totalBulan = $perStatus->sum('jumlah');
    $judulAktivitas = fn ($r) => match ($r->keputusan) {
        Keputusan::Diajukan => 'mengajukan',
        Keputusan::DikirimUlang => 'mengirim ulang',
        Keputusan::Disetujui => 'menyetujui',
        Keputusan::Ditolak => 'menolak',
        Keputusan::Dikembalikan => 'mengembalikan',
        default => 'memperbarui',
    };
@endphp

<x-layout.admin judul="Dashboard">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">Dashboard</h1>
            <p class="text-ink-2">Ringkasan {{ $periode === 'kemarin' ? 'hari kerja sebelumnya' : 'hari ini' }}, {{ Format::tanggalPanjang($tanggal) }}{{ $periode === 'kemarin' ? '' : ', per '.now()->format('H:i') }}.</p>
        </div>
        <form method="get" class="flex items-center gap-2">
            <input type="hidden" name="bulan" value="{{ $bulanan['bulan']->format('Y-m') }}">
            <label for="periode" class="sr-only">Periode</label>
            <select id="periode" name="periode" class="kontrol !w-auto" onchange="this.form.requestSubmit()">
                <option value="hari_ini" @selected($periode === 'hari_ini')>Periode: Hari ini</option>
                <option value="kemarin" @selected($periode === 'kemarin')>Periode: Hari kerja sebelumnya</option>
            </select>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="$hr ? 'Total Karyawan' : 'Anggota Tim'" :nilai="$totalKaryawan" :sub="$hr ? 'Karyawan aktif' : 'Bawahan langsung'" ikon="users" />
        <x-ui.stat label="Hadir" :nilai="$hadir" sub="Sudah presensi masuk" ikon="check" warna="ok" />
        <x-ui.stat label="Terlambat" :nilai="$terlambat" :sub="'Dari '.$hadir.' yang hadir'" ikon="clock" warna="warn" />
        <x-ui.stat label="Lembur Menunggu" :nilai="$menungguSaya" :sub="'Menunggu keputusan '.$tahapLabel" ikon="file-text" warna="warn" />
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-[1.45fr_1fr]">
        <section class="kartu p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-h3 !font-bold">Kehadiran 5 hari kerja terakhir</h2>
                <p class="text-label !font-normal text-ink-2">Jumlah hadir dari {{ $totalKaryawan }} karyawan</p>
            </div>
            <div class="mt-4 flex h-[210px] items-end gap-6 border-b border-[#C9D4E2] px-4 sm:gap-10" role="img"
                 aria-label="Grafik kehadiran: {{ collect($kehadiran)->map(fn ($h) => $h['label'].' '.$h['jumlah'])->join(', ') }}">
                @foreach ($kehadiran as $h)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                        <span class="font-semibold">{{ $h['jumlah'] }}</span>
                        <span class="w-full max-w-16 rounded-t-[6px] {{ $h['hariIni'] ? 'bg-blue-accent' : 'bg-blue' }}" style="height: {{ round($h['jumlah'] / $maksHadir * 80) }}%"></span>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-6 px-4 pt-2 sm:gap-10">
                @foreach ($kehadiran as $h)
                    <span class="flex-1 text-center text-label !font-normal text-ink-2">{{ $h['label'] }}</span>
                @endforeach
            </div>
            @if (collect($kehadiran)->contains('hariIni', true))
                <p class="mt-3 text-label !font-normal text-ink-2">Hari ini adalah data sementara pukul {{ now()->format('H:i') }} (hari berjalan).</p>
            @endif
        </section>

        <section class="kartu p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-h3 !font-bold">Pengajuan lembur per status</h2>
                <p class="text-label !font-normal text-ink-2">{{ now()->locale('id')->translatedFormat('M Y') }}, {{ $totalBulan }} pengajuan</p>
            </div>
            <ul class="space-y-2.5">
                @foreach ($perStatus as $s)
                    <li>
                        <div class="flex justify-between"><span>{{ $s['status']->label() }}</span><strong>{{ $s['jumlah'] }}</strong></div>
                        <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-[#EDF0F5]">
                            <div class="h-full rounded-full {{ $warnaBatang[$s['status']->warna()] }}" style="width: {{ round($s['jumlah'] / $maksStatus * 100) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    @include('admin.dashboard-bulanan')

    <section class="kartu mt-4 p-5">
        <h2 class="mb-1 text-h3 !font-bold">Izin dan cuti</h2>
        <dl>
            <div class="baris-data !font-normal"><dt class="!text-ink">Izin atau cuti hari ini</dt><dd><x-ui.badge warna="info">{{ $izinHariIni }}</x-ui.badge></dd></div>
            <div class="baris-data !font-normal"><dt class="!text-ink">Pengajuan menunggu</dt><dd><x-ui.badge warna="warn">{{ $izinMenunggu }}</x-ui.badge></dd></div>
            <div class="baris-data !font-normal"><dt class="!text-ink">Belum presensi</dt><dd><x-ui.badge warna="netral">{{ $belumPresensi }}</x-ui.badge></dd></div>
        </dl>
        <p class="mt-2 text-label !font-normal text-ink-2">Saldo cuti tidak ditampilkan. Aturan cuti belum ditetapkan perusahaan.</p>
    </section>

    <div class="mt-4 grid items-start gap-4 xl:grid-cols-[1.6fr_1fr]">
        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between p-5 pb-3">
                <h2 class="text-h3 !font-bold">Pengajuan lembur terbaru</h2>
                <a href="{{ route('admin.lembur.index') }}" class="tautan">Lihat semua</a>
            </div>
            @if ($lemburTerbaru->isEmpty())
                <x-ui.empty teks="Belum ada pengajuan lembur." />
            @else
                <x-ui.table :kepala="['No Pengajuan', 'Nama Karyawan', 'Tanggal Lembur', 'Status']">
                    @foreach ($lemburTerbaru as $l)
                        <tr>
                            <td class="font-bold text-navy"><a href="{{ route('admin.lembur.show', $l) }}" class="hover:underline">{{ $l->no_pengajuan }}</a></td>
                            <td>{{ $l->karyawan->nama }}</td>
                            <td class="whitespace-nowrap">{{ $l->rentangTanggal() }}</td>
                            <td><x-ui.badge :status="$l->status" /></td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </section>

        <div class="space-y-4">
            <section class="rounded-card border border-warn bg-warn-tint p-5">
                <h2 class="flex items-center gap-2 text-h3 !font-bold !text-warn-ink">@svg('lucide-clock', 'size-5') Perlu tindakan {{ $tahapLabel }}</h2>
                @if ($menungguSaya)
                    <p class="mt-2 text-ink"><strong>{{ $menungguSaya }} pengajuan lembur</strong> menunggu keputusan {{ $tahapLabel }}. @if ($tertua) Yang tertua: {{ $tertua->no_pengajuan }} (diajukan {{ Format::tanggal($tertua->diajukan_pada) }}). @endif</p>
                @else
                    <p class="mt-2 text-ink">Tidak ada pengajuan lembur yang menunggu keputusan {{ $tahapLabel }}.</p>
                @endif
                @if ($dinasPerhatian)
                    <p class="mt-2 text-ink"><strong>{{ $dinasPerhatian }} pengajuan dinas luar</strong> {{ $hr ? 'menunggu keputusan HR' : 'dikembalikan HR untuk direvisi' }}. <a href="{{ route('admin.dinas.index', ['status' => $hr ? 'menunggu_hr' : 'dikembalikan']) }}" class="tautan">Buka dinas luar</a></p>
                @endif
                <x-ui.button :href="route('admin.lembur.index', ['status' => $tahapSaya->value])" class="mt-3">Buka antrean {{ $tahapSaya->label() }}</x-ui.button>
            </section>

            <section class="kartu p-5">
                <h2 class="mb-1 text-h3 !font-bold">Aktivitas terbaru</h2>
                @forelse ($aktivitas as $r)
                    <div class="flex gap-2.5 border-t border-line py-2.5 first-of-type:border-t-0">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-blue-accent" aria-hidden="true"></span>
                        <div>
                            <p>{{ $r->pelaku?->nama ?? 'Sistem' }} {{ $judulAktivitas($r) }} {{ $r->lembur?->no_pengajuan ?? $r->izin?->no_pengajuan ?? $r->dinas?->no_pengajuan }}</p>
                            <p class="text-label !font-normal text-ink-2">{{ Format::waktu($r->created_at) }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-ink-2">Belum ada aktivitas.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layout.admin>
