@php
    $pengguna = auth()->user();
    $hariIni = today()->toDateString();
    $jadwal = $lembur?->jadwal->first();
@endphp

<x-layout.mobile judul="Lembur Dadakan" :kembali="route('m.lembur.index')" :nav="false">
    <form method="post" action="{{ $lembur ? route('m.lembur.dadakan.update', $lembur) : route('m.lembur.dadakan.store') }}" class="flex flex-1 flex-col">
        @csrf
        @if ($lembur) @method('PUT') @endif

        <div class="flex-1 space-y-4 p-4">
            <x-ui.alert varian="warn">
                <strong class="block">Lembur dadakan</strong>
                Lembur dadakan tetap memakai <strong>Surat Perintah Lembur</strong>. Setelah dikirim, <strong>HR langsung menerima notifikasi</strong> dan PIC diberi tahu.
            </x-ui.alert>

            <div>
                <p class="mb-1 text-label font-semibold">Nama Karyawan</p>
                <div class="kontrol flex items-center justify-between" aria-disabled="true">
                    <span>{{ $pengguna->nama }}</span><span class="text-label !font-normal">{{ $pengguna->nik }}</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <x-ui.select label="No PO" name="no_po" :wajib="true" kosong="Pilih" :nilai="$lembur?->no_po" :pilihan="array_combine($daftarPo, $daftarPo)" />
                <x-ui.select label="Lokasi kerja" name="id_lokasi" :wajib="true" :nilai="$lembur?->id_lokasi" :pilihan="$daftarLokasi->pluck('nama', 'id_lokasi')" />
            </div>

            <x-ui.date label="Tanggal" name="jadwal[0][tanggal]" :nilai="$hariIni" :terkunci="true" :wajib="true" />

            <div class="grid grid-cols-2 gap-3">
                <x-ui.input label="Jam mulai" name="jadwal[0][jam_mulai]" :wajib="true" :nilai="old('jadwal.0.jam_mulai', $jadwal?->jamMulai() ?? '17:00')" inputmode="numeric" maxlength="5" placeholder="17:00" oninput="this.value = formatJam(this.value)" />
                <x-ui.input label="Jam selesai" name="jadwal[0][jam_selesai]" :wajib="true" :nilai="old('jadwal.0.jam_selesai', $jadwal?->jamSelesai() ?? '21:00')" inputmode="numeric" maxlength="5" placeholder="21:00" oninput="this.value = formatJam(this.value)" />
            </div>

            <x-ui.textarea label="Alasan mendesak" name="alasan_mendesak" :wajib="true" :nilai="$lembur?->alasan_mendesak" />
            <x-ui.textarea label="Uraian tugas kerja lembur" name="uraian" :wajib="true" :nilai="$lembur?->uraian" rows="2" />
        </div>

        <div class="sticky bottom-0 border-t border-line bg-surface p-4">
            <x-ui.button type="submit" ikon="zap" :besar="true">Kirim ke HR sekarang</x-ui.button>
        </div>
    </form>
</x-layout.mobile>
