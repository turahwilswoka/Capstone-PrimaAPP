@php
    use App\Enums\JenisIzin;
    $jenisTerpilih = old('jenis', $izin?->jenis->value ?? 'izin');
    $tersimpan = $izin?->bukti->map(fn ($b) => ['id' => $b->id_bukti, 'nama' => $b->nama_berkas, 'info' => $b->labelTipe().' · '.$b->labelUkuran()])->values()->all() ?? [];
    $jumlahGalat = count($errors->keys());
    $pokokGalat = collect(['alasan' => 'Alasan', 'bukti' => 'bukti', 'tgl_mulai' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai'])
        ->filter(fn ($label, $kunci) => $errors->has($kunci))->values();
@endphp

<x-layout.mobile judul="Ajukan Izin atau Cuti" :kembali="route('m.izin.index')" :nav="false">
    <form method="post" enctype="multipart/form-data" action="{{ $izin ? route('m.izin.update', $izin) : route('m.izin.store') }}" class="flex flex-1 flex-col">
        @csrf
        @if ($izin) @method('PUT') @endif

        <div class="flex-1 space-y-4 p-4">
            @if ($jumlahGalat)
                <x-ui.alert varian="bad">
                    <strong>{{ $jumlahGalat }} hal perlu diperbaiki.</strong>
                    {{ $pokokGalat->isNotEmpty() ? ucfirst($pokokGalat->join(', ', ' dan ')).' wajib diisi sebelum mengirim.' : 'Periksa kolom bergaris merah.' }}
                </x-ui.alert>
            @endif

            @if ($izin?->status === \App\Enums\StatusPengajuan::Dikembalikan)
                <x-ui.alert ikon="undo-2">Pengajuan {{ $izin->no_pengajuan }} dikembalikan untuk revisi. Perbaiki lalu kirim ulang.</x-ui.alert>
            @endif

            <fieldset>
                <legend class="mb-1 text-label font-semibold">Jenis pengajuan <span class="text-bad-ink" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (JenisIzin::cases() as $j)
                        <x-ui.radio-card name="jenis" :nilai="$j->value" :label="$j->label()" :terpilih="$jenisTerpilih === $j->value" />
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-2 gap-3">
                <x-ui.date label="Mulai" name="tgl_mulai" :wajib="true" :nilai="$izin?->tgl_mulai" />
                <x-ui.date label="Selesai" name="tgl_selesai" :wajib="true" :nilai="$izin?->tgl_selesai" />
            </div>

            <x-ui.textarea label="Alasan" name="alasan" :wajib="true" :nilai="$izin?->alasan" placeholder="Tulis alasan singkat dan jelas" />

            <x-ui.upload :tersimpan="$tersimpan">
                Contoh: surat dokter untuk sakit, surat undangan atau keterangan untuk izin, surat pendukung untuk cuti. Jika memilih lebih dari 5 berkas, hanya 5 pertama yang diambil.
            </x-ui.upload>
        </div>

        <div class="sticky bottom-0 grid grid-cols-2 gap-2 border-t border-line bg-surface p-4">
            <x-ui.button type="submit" name="aksi" value="draf" varian="sekunder" :besar="true">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="aksi" value="kirim" :besar="true">Kirim</x-ui.button>
        </div>
    </form>
</x-layout.mobile>
