@props(['pengajuan', 'aksiUrl', 'ringkasan', 'konteks', 'jenisLabel', 'tambahanSetuju' => null])
@php
    $gagalAksi = old('aksi');
    $kolomGalat = $errors->has('catatan');
    $alasanAwal = $gagalAksi === 'tolak' ? (string) old('catatan') : '';
    $revisiAwal = $gagalAksi === 'kembalikan' ? (string) old('catatan') : '';
@endphp

<x-ui.dialog id="dialog-setujui" judul="Setujui pengajuan {{ $jenisLabel }}?" ikon="check" warna="ok">
    <dl class="rounded-card bg-page px-3 py-1">
        @foreach ($ringkasan as $label => $isi)
            <div class="baris-data"><dt>{{ $label }}</dt><dd>{{ $isi }}</dd></div>
        @endforeach
    </dl>
    <p class="my-4 text-ink-2">
        @if ($pengajuan->status === \App\Enums\StatusPengajuan::MenungguPic)
            Setelah disetujui, pengajuan diteruskan ke HR dan tercatat pada riwayat persetujuan.
        @else
            Setelah disetujui, status pengajuan berubah menjadi Disetujui dan tercatat pada riwayat persetujuan.
        @endif
        {{ $tambahanSetuju }}
    </p>
    <form method="post" action="{{ $aksiUrl }}" class="flex justify-end gap-2">
        @csrf
        <input type="hidden" name="aksi" value="setujui">
        <x-ui.button varian="sekunder" data-tutup-dialog data-fokus-awal>Batal</x-ui.button>
        <x-ui.button type="submit">Setujui</x-ui.button>
    </form>
</x-ui.dialog>

<x-ui.dialog id="dialog-tolak" judul="Tolak pengajuan {{ $jenisLabel }}?" ikon="x" warna="bad" :buka-otomatis="$kolomGalat && $gagalAksi === 'tolak'">
    <p class="mb-3 text-ink-2">{{ $konteks }}</p>
    <form method="post" action="{{ $aksiUrl }}" x-data="{ catatan: @js($alasanAwal) }">
        @csrf
        <input type="hidden" name="aksi" value="tolak">
        <label for="alasan-tolak" class="mb-1 block text-label font-semibold">Alasan penolakan <span class="text-bad-ink" aria-hidden="true">*</span></label>
        <textarea id="alasan-tolak" name="catatan" rows="4" x-model="catatan" data-fokus-awal placeholder="Tulis alasan agar karyawan memahami keputusan."
                  class="kontrol" :class="!catatan.trim() && 'kontrol-galat'"></textarea>
        <p x-show="!catatan.trim()" class="mt-1 flex items-center gap-1.5 text-label text-bad-ink">@svg('lucide-circle-alert', 'size-4 shrink-0') Alasan wajib diisi.</p>
        <div class="mt-4 flex justify-end gap-2">
            <x-ui.button varian="sekunder" data-tutup-dialog>Batal</x-ui.button>
            <x-ui.button type="submit" varian="bahaya" ::disabled="!catatan.trim()">Tolak Pengajuan</x-ui.button>
        </div>
    </form>
</x-ui.dialog>

<x-ui.dialog id="dialog-kembalikan" judul="Kembalikan untuk revisi?" ikon="undo-2" :buka-otomatis="$kolomGalat && $gagalAksi === 'kembalikan'">
    <p class="mb-3 text-ink-2">{{ $konteks }}</p>
    <form method="post" action="{{ $aksiUrl }}" x-data="{ catatan: @js($revisiAwal) }">
        @csrf
        <input type="hidden" name="aksi" value="kembalikan">
        <label for="catatan-revisi" class="mb-1 block text-label font-semibold">Catatan revisi <span class="text-bad-ink" aria-hidden="true">*</span></label>
        <textarea id="catatan-revisi" name="catatan" rows="4" x-model="catatan" data-fokus-awal placeholder="Tulis bagian yang perlu diperbaiki."
                  class="kontrol" :class="!catatan.trim() && 'kontrol-galat'"></textarea>
        <p x-show="!catatan.trim()" class="mt-1 flex items-center gap-1.5 text-label text-bad-ink">@svg('lucide-circle-alert', 'size-4 shrink-0') Catatan revisi wajib diisi.</p>
        <p class="mt-2 text-label !font-normal text-ink-2">Karyawan dapat memperbaiki data dan mengirim ulang. Pengajuan kembali ke antrean persetujuan.</p>
        <div class="mt-4 flex justify-end gap-2">
            <x-ui.button varian="sekunder" data-tutup-dialog>Batal</x-ui.button>
            <x-ui.button type="submit" ::disabled="!catatan.trim()">Kembalikan</x-ui.button>
        </div>
    </form>
</x-ui.dialog>
