@php
    use App\Enums\JenisTujuan;
    $ubah = (bool) $dinas;
    $hr = auth()->user()->isHr();
    $judul = $ubah ? 'Revisi Dinas Luar' : 'Ajukan Dinas Luar';
    $jenisTerpilih = old('jenis_tujuan', $dinas?->jenis_tujuan->value ?? 'luar_kota');
@endphp

<x-layout.admin :judul="$judul" :cari-di="route('admin.dinas.index')" cari-petunjuk="Cari karyawan, tujuan, atau nomor">
    <x-admin.remah :induk="$hr ? 'Dinas Luar' : 'Pengajuan Dinas Luar'" :induk-url="route('admin.dinas.index')" :ini="$judul" />
    <h1 class="mb-4 text-[28px] leading-9 font-bold">{{ $judul }}</h1>

    @if ($pilihan->isEmpty())
        <x-ui.alert varian="warn" class="max-w-[760px]">
            {{ $hr ? 'Belum ada akun PIC aktif. Buat akun PIC lebih dulu di Data Karyawan.' : 'Anda belum punya anggota tim aktif. Hubungi HR untuk mengatur atasan karyawan.' }}
        </x-ui.alert>
    @else
        <form method="post" action="{{ $ubah ? route('admin.dinas.update', $dinas) : route('admin.dinas.store') }}" class="kartu max-w-[760px] space-y-4 p-5">
            @csrf
            @if ($ubah) @method('PUT') @endif

            @if ($ubah)
                @php($revisi = $dinas->riwayat->where('keputusan', \App\Enums\Keputusan::Dikembalikan)->last())
                <x-ui.alert ikon="undo-2">
                    {{ $dinas->no_pengajuan }} dikembalikan HR untuk direvisi.
                    @if ($revisi?->catatan)<strong class="mt-1 block">Catatan HR:</strong> {{ $revisi->catatan }}@endif
                </x-ui.alert>
            @endif

            <x-ui.select :label="$hr ? 'PIC yang berangkat' : 'Karyawan'" name="id_karyawan" :wajib="true" kosong="Pilih karyawan" :nilai="$dinas?->id_karyawan"
                :pilihan="$pilihan->mapWithKeys(fn ($k) => [$k->id_karyawan => $k->nama.' ('.$k->nik.')'])" />

            <fieldset>
                <legend class="mb-1 text-label font-semibold">Jenis tujuan <span class="text-bad-ink" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (JenisTujuan::cases() as $j)
                        <x-ui.radio-card name="jenis_tujuan" :nilai="$j->value" :label="ucfirst($j->label())" :terpilih="$jenisTerpilih === $j->value" />
                    @endforeach
                </div>
                @error('jenis_tujuan')<p class="mt-1 text-label text-bad-ink">{{ $message }}</p>@enderror
            </fieldset>

            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.input label="Tujuan" name="tujuan" :wajib="true" :nilai="$dinas?->tujuan" placeholder="Surabaya, Jawa Timur" required />
                <x-ui.input label="Keperluan" name="keperluan" :wajib="true" :nilai="$dinas?->keperluan" placeholder="Kunjungan pelanggan" required />
                <x-ui.date label="Berangkat" name="tgl_mulai" :wajib="true" :nilai="$dinas?->tgl_mulai" />
                <x-ui.date label="Kembali" name="tgl_selesai" :wajib="true" :nilai="$dinas?->tgl_selesai" />
            </div>

            <x-ui.alert>
                @if ($hr)
                    Dinas luar PIC dicatat dan langsung disetujui karena HR atasan PIC. Setelah itu terbitkan QR di menu QR Dinas Luar.
                @else
                    Pengajuan dikirim ke HR. QR dinas hanya dapat diterbitkan setelah HR menyetujui, dan dinas harus diajukan sebelum berangkat.
                @endif
            </x-ui.alert>

            <div class="flex justify-end gap-2">
                <x-ui.button varian="sekunder" :href="route('admin.dinas.index')">Batal</x-ui.button>
                <x-ui.button type="submit" ikon="send">{{ $hr ? 'Catat dan Setujui' : ($ubah ? 'Kirim Ulang ke HR' : 'Kirim ke HR') }}</x-ui.button>
            </div>
        </form>
    @endif
</x-layout.admin>
