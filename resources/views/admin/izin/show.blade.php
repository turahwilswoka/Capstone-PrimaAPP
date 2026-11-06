@php
    $k = $izin->karyawan;
    $judulIndeks = auth()->user()->isHr() ? 'Pengajuan Izin dan Cuti' : 'Persetujuan Izin dan Cuti';
    $bisaPutuskan = auth()->user()->can('putuskan', $izin);
    $berkas = $izin->bukti->map(fn ($b) => [
        'id' => $b->id_bukti,
        'nama' => $b->nama_berkas,
        'gambar' => $b->isGambar(),
        'url' => route('berkas.bukti', $b),
        'unduh' => route('berkas.bukti', [$b, 'unduh' => 1]),
    ])->values();
@endphp

<x-layout.admin :judul="$izin->no_pengajuan" :cari-di="route('admin.izin.index')" cari-petunjuk="Cari karyawan, NIK, atau nomor">
    <x-admin.remah :induk="$judulIndeks" :induk-url="route('admin.izin.index')" :ini="$izin->no_pengajuan" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] leading-9 font-bold">{{ $izin->no_pengajuan }}</h1>
            <x-ui.badge warna="info" ikon="calendar">{{ $izin->jenis->label() }}</x-ui.badge>
            <x-ui.badge :status="$izin->status" />
        </div>
        @if ($bisaPutuskan)
            <x-admin.tombol-keputusan />
        @endif
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-4">
            <x-ui.card judul="Informasi pengajuan">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-3">
                    @foreach (['Nama Karyawan' => $k->nama, 'NIK' => $k->nik, 'Departemen' => $k->departemen, 'Jenis' => $izin->jenis->label(), 'Periode' => $izin->rentangTanggal(), 'Durasi' => $izin->jumlahHari().' hari'] as $label => $isi)
                        <div><dt class="text-label !font-normal text-ink-2">{{ $label }}</dt><dd class="font-semibold text-navy">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-3 border-t border-line pt-3">
                    <p class="text-label !font-normal text-ink-2">Alasan</p>
                    <p>{{ $izin->alasan }}</p>
                </div>
            </x-ui.card>

            <section class="kartu p-5" x-data="{ daftar: @js($berkas), aktif: 0, get pilih() { return this.daftar[this.aktif] } }">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-h3 !font-bold">Bukti pendukung</h2>
                    <x-ui.badge warna="info" ikon="paperclip">{{ $izin->bukti->count() }} berkas</x-ui.badge>
                </div>

                @if ($izin->bukti->isEmpty())
                    <x-ui.empty teks="Belum ada bukti pada pengajuan ini." ikon="paperclip" />
                @else
                    <div class="grid gap-4 lg:grid-cols-[1fr_1.25fr]">
                        <div>
                            <ul class="space-y-2">
                                @foreach ($izin->bukti as $b)
                                    <li>
                                        <button type="button" @click="aktif = {{ $loop->index }}" class="flex min-h-11 w-full items-center gap-3 rounded-card border p-3 text-left transition-colors duration-150"
                                                :class="aktif === {{ $loop->index }} ? 'border-blue bg-info-tint' : 'border-line hover:bg-page'" :aria-pressed="aktif === {{ $loop->index }}">
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-ctl bg-info-tint text-blue">@svg('lucide-file-text', 'size-5')</span>
                                            <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $b->nama_berkas }}</span><span class="text-caption text-ink-2">{{ $b->labelTipe() }} · {{ $b->labelUkuran() }}</span></span>
                                            <span x-show="aktif === {{ $loop->index }}">@svg('lucide-eye', 'size-5')</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-ink-2">{{ $izin->bukti->count() }} dari maksimal 5 berkas.</p>
                        </div>

                        <div class="rounded-card border border-line bg-page p-3">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <strong class="min-w-0 flex-1 truncate" x-text="pilih.nama"></strong>
                                <a :href="pilih.unduh" class="tombol tombol-sekunder !min-h-9 !py-1.5">Unduh</a>
                                <a :href="pilih.url" target="_blank" rel="noopener" class="tombol tombol-sekunder !min-h-9 !py-1.5">Buka penuh</a>
                            </div>
                            <template x-if="pilih.gambar">
                                <img :src="pilih.url" :alt="'Pratinjau ' + pilih.nama" class="max-h-[420px] w-full rounded-ctl border border-line bg-surface object-contain">
                            </template>
                            <template x-if="!pilih.gambar">
                                <iframe :src="pilih.url" :title="'Pratinjau ' + pilih.nama" class="h-[420px] w-full rounded-ctl border border-line bg-surface"></iframe>
                            </template>
                        </div>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-4">
            <x-ui.card judul="Riwayat persetujuan">
                <x-ui.timeline :langkah="$langkah" />
            </x-ui.card>
            <x-ui.alert>Alasan dan bukti wajib untuk izin, sakit, dan cuti. Saldo cuti tidak ditampilkan karena aturan cuti belum ditetapkan perusahaan.</x-ui.alert>
        </div>
    </div>

    @if ($bisaPutuskan)
        <x-admin.keputusan :pengajuan="$izin" :aksi-url="route('admin.izin.putuskan', $izin)" :konteks="$izin->no_pengajuan.' · '.$k->nama.' · '.$izin->rentangTanggal()" :jenis-label="$izin->labelJenis()"
            :ringkasan="['No Pengajuan' => $izin->no_pengajuan, 'Karyawan' => $k->nama.' ('.$k->nik.')', 'Periode' => $izin->rentangTanggal().' ('.$izin->jumlahHari().' hari)', 'Bukti' => $izin->bukti->count().' berkas']" />
    @endif
</x-layout.admin>
