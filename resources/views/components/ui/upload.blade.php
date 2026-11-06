@props(['tersimpan' => []])
@php($galat = $errors->has('bukti') || $errors->has('bukti.*'))

<div x-data="unggahBukti(@js($tersimpan))">
    <p class="mb-1 text-label font-semibold text-ink">Bukti (1 sampai 5 berkas) <span class="text-bad-ink" aria-hidden="true">*</span></p>

    <template x-for="id in hapusBukti" :key="id">
        <input type="hidden" name="hapus_bukti[]" :value="id">
    </template>

    <ul class="mb-2 space-y-2" x-show="jumlah > 0" x-cloak>
        <template x-for="(b, i) in tersimpan" :key="b.id">
            <x-ui.upload-baris hapus="hapusTersimpan(i)" />
        </template>
        <template x-for="(b, i) in daftarBaru" :key="b.nama + i">
            <x-ui.upload-baris hapus="hapusBaru(i)" />
        </template>
    </ul>

    <label x-show="jumlah < 5"
           @class(['flex cursor-pointer items-center gap-3 rounded-card border border-dashed p-3 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-blue-accent', 'border-bad-btn bg-[#FFF8F8]' => $galat, 'border-blue bg-info-tint' => ! $galat])>
        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface text-blue">@svg('lucide-upload', 'size-5')</span>
        <span class="min-w-0 flex-1">
            <span class="block text-h3 !font-semibold">Unggah bukti</span>
            <span class="block text-label !font-normal text-ink-2">Pilih berkas atau foto. PDF, JPG, PNG.</span>
        </span>
        <span class="font-semibold"><span x-text="jumlah">0</span>/5</span>
        <input x-ref="masukan" type="file" name="bukti[]" multiple accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="sr-only" @change="pilih($event)">
    </label>

    <p x-cloak x-show="pesan" x-text="pesan" class="mt-1 text-label text-warn-ink"></p>
    @error('bukti')
        <p class="mt-1 flex items-start gap-1.5 text-label text-bad-ink">@svg('lucide-circle-alert', 'mt-px size-4 shrink-0') {{ $message }}</p>
    @enderror
    @foreach (collect($errors->get('bukti.*'))->flatten()->unique() as $pesan)
        <p class="mt-1 flex items-start gap-1.5 text-label text-bad-ink">@svg('lucide-circle-alert', 'mt-px size-4 shrink-0') {{ $pesan }}</p>
    @endforeach
    <p class="mt-1 text-caption text-ink-2">{{ $slot }}</p>
</div>
