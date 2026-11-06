@php
    $pengguna = auth()->user();
    $jadwalAwal = old('jadwal', $lembur?->jadwal->map(fn ($j) => ['tanggal' => $j->tanggal->toDateString(), 'jam_mulai' => $j->jamMulai(), 'jam_selesai' => $j->jamSelesai()])->all() ?? []);
    $awal = [
        'no_po' => old('no_po', $lembur?->no_po ?? ''),
        'id_lokasi' => old('id_lokasi', $lembur?->id_lokasi ?? $daftarLokasi->first()?->id_lokasi),
        'jenis_hari' => old('jenis_hari', $lembur?->jenis_hari->value ?? 'hari_kerja'),
        'uraian' => old('uraian', $lembur?->uraian ?? ''),
        'jadwal' => array_values($jadwalAwal),
    ];
@endphp

<x-layout.mobile judul="Ajukan Lembur" :kembali="route('m.lembur.index')" :nav="false">
    <form x-ref="form" @keydown.enter="if (! ['TEXTAREA', 'BUTTON'].includes($event.target.tagName)) $event.preventDefault()" method="post" action="{{ $lembur ? route('m.lembur.update', $lembur) : route('m.lembur.store') }}" class="flex flex-1 flex-col"
          x-data="lemburForm({ awal: @js($awal), galatServer: @js((object) $errors->toArray()), pratinjauUrl: @js(route('m.lembur.pratinjau', [], false)) })">
        @csrf
        @if ($lembur) @method('PUT') @endif
        <input type="hidden" name="aksi" :value="aksi">

        <div class="border-b border-line bg-surface px-4 pb-3">
            <div class="flex gap-1.5" aria-hidden="true">
                @foreach ([1, 2, 3] as $n)
                    <span class="h-1.5 flex-1 rounded-full" :class="langkah >= {{ $n }} ? 'bg-blue' : 'bg-line'"></span>
                @endforeach
            </div>
            <p class="mt-2 text-label font-semibold" aria-live="polite">Langkah <span x-text="langkah"></span> dari 3 · <span x-text="judulLangkah"></span></p>
        </div>

        {{-- Langkah 1 --}}
        <div x-show="langkah === 1" class="flex-1 space-y-4 p-4">
            <div>
                <p class="mb-1 text-label font-semibold">Nama karyawan</p>
                <div class="kontrol flex items-center justify-between" aria-disabled="true">
                    <span>{{ $pengguna->nama }}</span><span class="text-label !font-normal">{{ $pengguna->nik }}</span>
                </div>
            </div>
            <div>
                <label for="no_po" class="mb-1 block text-label font-semibold">No PO</label>
                <select id="no_po" name="no_po" x-model="data.no_po" class="kontrol" :class="pesan('no_po') && 'kontrol-galat'">
                    <option value="">Pilih No PO</option>
                    @foreach ($daftarPo as $po)<option value="{{ $po }}">{{ $po }}</option>@endforeach
                </select>
                <x-mobile.galat kunci="no_po" />
            </div>
            <div>
                <label for="id_lokasi" class="mb-1 block text-label font-semibold">Lokasi kerja</label>
                <select id="id_lokasi" name="id_lokasi" x-model="data.id_lokasi" class="kontrol" :class="pesan('id_lokasi') && 'kontrol-galat'">
                    @foreach ($daftarLokasi as $l)<option value="{{ $l->id_lokasi }}">{{ $l->nama }}</option>@endforeach
                </select>
                <x-mobile.galat kunci="id_lokasi" />
            </div>
            <fieldset>
                <legend class="mb-1 text-label font-semibold">Jenis hari</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (\App\Enums\JenisHari::cases() as $j)
                        <x-ui.radio-card name="jenis_hari" :nilai="$j->value" :label="$j->label()" x-model="data.jenis_hari" />
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="uraian" class="mb-1 block text-label font-semibold">Uraian tugas kerja lembur</label>
                <textarea id="uraian" name="uraian" rows="3" x-model="data.uraian" class="kontrol" :class="pesan('uraian') && 'kontrol-galat'"></textarea>
                <x-mobile.galat kunci="uraian" />
                <p class="mt-1 text-caption text-ink-2">Tanggal lembur diisi pada langkah berikutnya.</p>
            </div>
        </div>

        {{-- Langkah 2 --}}
        <div x-cloak x-show="langkah === 2" class="flex-1 space-y-3 p-4">
            <template x-if="barisBermasalah > 0">
                <x-ui.alert varian="bad"><strong>Ada <span x-text="barisBermasalah"></span> baris perlu diperbaiki.</strong> Periksa kolom bergaris merah.</x-ui.alert>
            </template>
            <x-mobile.galat kunci="jadwal" />

            <template x-for="(baris, i) in jadwal" :key="i">
                <section class="kartu p-3" :class="barisGalat(i) && '!border-bad-btn'">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-ink">Jadwal <span x-text="i + 1"></span></h2>
                        <button type="button" class="flex size-11 items-center justify-center rounded-ctl text-ink-2 hover:bg-page disabled:opacity-40" @click="hapusBaris(i)" :disabled="jadwal.length === 1" :aria-label="'Hapus jadwal ' + (i + 1)">
                            @svg('lucide-trash-2', 'size-5')
                        </button>
                    </div>
                    <div class="grid grid-cols-[1.25fr_1fr_1fr] gap-2">
                        <div>
                            <label :for="'tgl' + i" class="mb-1 block text-caption text-ink-2">Tanggal</label>
                            <div x-data="pilihTanggal('')" x-modelable="nilai" x-model="baris.tanggal" class="kontrol relative !px-2.5" :class="pesan('jadwal.' + i + '.tanggal') && 'kontrol-galat'">
                                <span class="block text-label !font-normal" x-text="tampil || 'Pilih'"></span>
                                <input :id="'tgl' + i" type="date" :name="`jadwal[${i}][tanggal]`" x-model="nilai" @click="buka($event)" class="absolute inset-0 size-full cursor-pointer opacity-0">
                            </div>
                        </div>
                        <div>
                            <label :for="'mulai' + i" class="mb-1 block text-caption text-ink-2">Mulai</label>
                            <input :id="'mulai' + i" type="text" inputmode="numeric" maxlength="5" placeholder="17:00" :name="`jadwal[${i}][jam_mulai]`" x-model="baris.jam_mulai" @input="baris.jam_mulai = formatJam($event.target.value)" class="kontrol" :class="pesan('jadwal.' + i + '.jam_mulai') && 'kontrol-galat'">
                        </div>
                        <div>
                            <label :for="'selesai' + i" class="mb-1 block text-caption text-ink-2">Selesai</label>
                            <input :id="'selesai' + i" type="text" inputmode="numeric" maxlength="5" placeholder="20:00" :name="`jadwal[${i}][jam_selesai]`" x-model="baris.jam_selesai" @input="baris.jam_selesai = formatJam($event.target.value)" class="kontrol" :class="pesan('jadwal.' + i + '.jam_selesai') && 'kontrol-galat'">
                        </div>
                    </div>
                    <template x-for="k in ['tanggal', 'jam_mulai', 'jam_selesai']" :key="k">
                        <p x-show="pesan(`jadwal.${i}.${k}`)" x-text="pesan(`jadwal.${i}.${k}`)" class="mt-1.5 text-label text-bad-ink"></p>
                    </template>
                </section>
            </template>

            <button type="button" class="tombol w-full rounded-card border-dashed !border-blue text-blue disabled:opacity-40" @click="tambahBaris()" :disabled="jadwal.length >= maks">
                @svg('lucide-plus', 'size-5') Tambah jadwal (<span x-text="jadwal.length"></span>/8)
            </button>
        </div>

        {{-- Langkah 3 --}}
        <div x-cloak x-show="langkah === 3" class="flex-1 space-y-3 p-4">
            <div class="overflow-hidden rounded-ctl" x-data="zoomSurat">
                <div :style="`zoom:${zoom}`" x-html="htmlSurat"></div>
            </div>
            <x-ui.alert>Nama Manager HRD dan tanda tangan dikosongkan. Persetujuan dicatat pada status pengajuan, bukan pada gambar surat.</x-ui.alert>
        </div>

        <x-ui.sheet id="konfirmasi-lembur" judul="Kirim pengajuan lembur?">
            <dl class="rounded-card bg-page px-3 py-1">
                <div class="baris-data"><dt>Karyawan</dt><dd>{{ $pengguna->nama }}</dd></div>
                <div class="baris-data"><dt>No PO</dt><dd x-text="data.no_po"></dd></div>
                <div class="baris-data"><dt>Jadwal</dt><dd><span x-text="jadwal.length"></span> jadwal</dd></div>
                <div class="baris-data"><dt>Jenis hari</dt><dd x-text="data.jenis_hari === 'hari_kerja' ? 'Hari kerja' : 'Hari libur'"></dd></div>
            </dl>
            <p class="my-3 text-ink-2">Pengajuan diteruskan sesuai alur persetujuan. Setelah terkirim, data tidak dapat diubah kecuali dikembalikan untuk revisi.</p>
            <div class="grid grid-cols-[1fr_1.3fr] gap-2">
                <x-ui.button varian="sekunder" :besar="true" data-tutup-dialog>Periksa Lagi</x-ui.button>
                <x-ui.button type="submit" :besar="true" @click="aksi = 'kirim'">Ya, Kirim</x-ui.button>
            </div>
        </x-ui.sheet>

        <div class="sticky bottom-0 border-t border-line bg-surface p-4">
            <div x-show="langkah === 1" class="grid grid-cols-[auto_1fr] gap-2">
                <x-ui.button varian="sekunder" :besar="true" class="!w-auto" @click="kirimSebagai('draf')">Simpan Draf</x-ui.button>
                <x-ui.button :besar="true" @click="lanjutKeJadwal()">Lanjut: Atur Jadwal</x-ui.button>
            </div>
            <div x-cloak x-show="langkah === 2" class="grid grid-cols-[auto_1fr] gap-2">
                <x-ui.button varian="sekunder" :besar="true" class="!w-auto" @click="langkah = 1">Kembali</x-ui.button>
                <x-ui.button :besar="true" @click="lanjutKePratinjau()" ::disabled="memuatSurat">Lanjut: Pratinjau Surat</x-ui.button>
            </div>
            <div x-cloak x-show="langkah === 3" class="grid grid-cols-[auto_1fr] gap-2">
                <x-ui.button varian="sekunder" :besar="true" class="!w-auto" @click="langkah = 2">Ubah</x-ui.button>
                <x-ui.button :besar="true" data-buka-dialog="konfirmasi-lembur">Kirim Pengajuan</x-ui.button>
            </div>
        </div>
    </form>
</x-layout.mobile>
