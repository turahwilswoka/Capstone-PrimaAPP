@props(['lembur', 'kakiSurat' => true])
@php
    use App\Enums\JenisHari;
    use App\Support\Format;
    $karyawan = $lembur->karyawan;
    $baris = $lembur->jadwal->values();
    $seksi = 'relative inline-flex h-[33px] items-center gap-2 pr-10 pl-4 text-[13px] font-bold tracking-wide text-white';
    $potong = 'clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 100%, 0 100%); background:#09264B; border-radius:8px 0 0 0;';
@endphp

<article {{ $attributes->class('surat-a4 relative h-[1123px] w-[794px] overflow-hidden bg-white text-[#182536] shadow-lg') }} aria-label="Surat Perintah Lembur">
    {{-- Dekorasi digambar SVG agar tajam pada semua tingkat zoom dan saat dicetak. --}}
    <svg class="pointer-events-none absolute inset-0" width="794" height="1123" viewBox="0 0 794 1123" aria-hidden="true">
        <rect width="13" height="1123" fill="#09264B"/><rect x="13" width="4" height="1123" fill="#1457A6"/>
        <path d="M644 0c8 50 62 87 150 84V0Z" fill="#09264B"/>
        <path d="M632 0c10 58 72 96 162 93" fill="none" stroke="#D9AC45" stroke-width="3"/>
        <path d="M564 1123c8-68 98-118 230-118v118Z" fill="#09264B"/>
        <path d="M552 1123c8-82 106-132 242-130" fill="none" stroke="#D9AC45" stroke-width="3"/>
    </svg>

    <div class="absolute inset-0 pt-[30px] pr-[49px] pl-[48px]">
        <header class="flex items-start gap-[36px]">
            <img src="{{ asset('images/logo-lengkap.png') }}" alt="PT Prima Surface Indonesia" width="145" class="mt-1 h-auto w-[145px]">
            <div class="flex-1 pt-[24px]">
                <h1 class="font-surat text-[56px] leading-[56px] font-extrabold whitespace-nowrap text-navy" style="font-family:var(--font-surat)">SURAT PERINTAH LEMBUR</h1>
                <div class="mt-3 flex w-[440px] items-center gap-2" aria-hidden="true">
                    <span class="h-px flex-1 bg-gold"></span><span class="size-2 rotate-45 bg-gold"></span><span class="h-px flex-1 bg-gold"></span>
                </div>
                <p class="mt-2.5 text-[14px] text-[#3E4C5E]">Formulir resmi perintah kerja lembur karyawan</p>
                <p class="text-[14px] font-bold text-navy">PT Prima Surface Indonesia</p>
            </div>
        </header>

        <section class="mt-[16px]">
            <h2 class="{{ $seksi }}" style="{{ $potong }}">@svg('lucide-clipboard-list', 'size-4') INFORMASI LEMBUR</h2>
            <div class="-mt-px flex rounded-[0_10px_10px_10px] border border-navy px-[20px] py-[12px] text-[13.5px]">
                <dl class="w-[296px] shrink-0 space-y-[12px] border-r border-dotted border-[#7A889B] pr-[20px]">
                    @foreach ([['user', 'Nama Karyawan', $karyawan->nama], ['file', 'No PO', $lembur->no_po], ['map-pin', 'Lokasi Kerja', $lembur->lokasi?->nama ?? '-']] as [$ikon, $label, $isi])
                        <div class="flex items-center gap-2">
                            @svg('lucide-'.$ikon, 'size-[18px] shrink-0 text-navy')
                            <dt class="w-[100px] shrink-0 whitespace-nowrap">{{ $label }}</dt><span>:</span>
                            <dd class="min-w-0 flex-1 truncate border-b border-dotted border-[#7A889B] pb-0.5 font-semibold text-navy">{{ $isi }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="flex-1 border-r border-dotted border-[#7A889B] px-[16px]">
                    <p>Lembur pada :</p>
                    <p class="mt-2 font-semibold text-navy">{{ $lembur->rentangTanggal() }}</p>
                </div>
                <div class="w-[150px] space-y-[20px] pt-1 pl-[20px]">
                    @foreach (JenisHari::cases() as $jenis)
                        <p class="flex items-center gap-2.5">
                            <span class="flex size-5 items-center justify-center rounded-[4px] border border-navy text-navy">
                                @if ($lembur->jenis_hari === $jenis) @svg('lucide-check', 'size-4') @endif
                            </span>
                            {{ $jenis->label() }}
                            @if ($lembur->jenis_hari === $jenis)<span class="sr-only">(dipilih)</span>@endif
                        </p>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mt-[18px]">
            <h2 class="{{ $seksi }}" style="{{ $potong }}">@svg('lucide-clipboard-list', 'size-4') URAIAN TUGAS KERJA LEMBUR</h2>
            <div class="-mt-px rounded-[0_10px_10px_10px] border border-navy px-[20px] pt-[12px] pb-[14px]">
                <p class="min-h-[24px] border-b border-dotted border-[#7A889B] text-[14px] leading-[24px] font-semibold text-navy">{{ \Illuminate\Support\Str::limit((string) $lembur->uraian, 200) }}</p>
                <p class="h-[28px] border-b border-dotted border-[#7A889B]"></p>
                <p class="h-[28px] border-b border-dotted border-[#7A889B]"></p>
            </div>
        </section>

        <section class="mt-[18px]">
            <h2 class="{{ $seksi }}" style="{{ $potong }}">@svg('lucide-users', 'size-4') MEMBERIKAN PERINTAH LEMBUR KEPADA</h2>
            <div class="-mt-px overflow-hidden rounded-[0_10px_10px_10px] border border-navy">
                <table class="w-full border-collapse text-[13.5px]">
                    <thead class="text-white">
                        <tr class="bg-navy">
                            <th rowspan="2" class="w-[55px] border-r border-white/20 py-1 font-semibold">No</th>
                            <th rowspan="2" class="border-r border-white/20 py-1 font-semibold">Tanggal Lembur</th>
                            <th colspan="2" class="h-[28px] font-semibold">Jam Lembur</th>
                        </tr>
                        <tr class="bg-[#0F3D7A]">
                            <th class="h-[28px] w-[133px] border-r border-white/20 font-semibold">Mulai</th>
                            <th class="w-[133px] font-semibold">Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < 8; $i++)
                            @php($j = $baris->get($i))
                            <tr class="h-[32px] {{ $i ? 'border-t border-[#C9D4E2]' : '' }}">
                                <td class="border-r border-[#C9D4E2] text-center">{{ $i + 1 }}</td>
                                <td class="border-r border-[#C9D4E2] pl-[14px] font-semibold text-navy">{{ $j ? Format::tanggalPanjang($j->tanggal) : '' }}</td>
                                <td class="border-r border-[#C9D4E2] text-center font-semibold text-navy">{{ $j?->jamMulai() }}</td>
                                <td class="text-center font-semibold text-navy">{{ $j?->jamSelesai() }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </section>

        <section class="relative z-[1] mt-[18px] grid grid-cols-3 rounded-[10px] border border-navy bg-white py-[12px] text-center text-[12.5px] font-semibold text-navy">
            @foreach ([['user', 'DIBUAT OLEH', 'MANAGER HRD', '( ............................ )'], ['clipboard-check', 'MENGETAHUI', 'PIC', '( '.($karyawan->atasan?->nama ?? '............................').' )'], ['user', 'MENGETAHUI', 'KARYAWAN', '( '.$karyawan->nama.' )']] as [$ikon, $baris1, $baris2, $nama])
                <div class="{{ $loop->last ? '' : 'border-r border-dotted border-[#7A889B]' }} px-2">
                    @svg('lucide-'.$ikon, 'mx-auto mb-1 size-5')
                    <p>{{ $baris1 }}<br>{{ $baris2 }}</p>
                    <p class="mt-[16px]">{{ $nama }}</p>
                </div>
            @endforeach
        </section>

        <div class="relative z-[1] mt-[14px] flex w-[500px] items-start gap-3 text-[12px] leading-[16px] text-[#3E4C5E]">
            @svg('lucide-clipboard-list', 'mt-0.5 size-6 shrink-0 text-navy')
            <p><strong class="text-navy">Catatan:</strong><br>Surat Perintah Lembur ini menjadi dasar perhitungan upah lembur sesuai dengan ketentuan perusahaan yang berlaku.</p>
        </div>

        @if ($kakiSurat)
            <p class="mt-[10px] w-[500px] text-[10.5px] text-ink-2">Status pengajuan: {{ $lembur->status->label() }} · dicetak {{ Format::waktu(now()) }}</p>
        @endif
    </div>
</article>
