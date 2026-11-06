@php($status = $qr->statusTurunan())

<x-layout.mobile judul="QR dinas valid" :nav="false">
    <div class="flex flex-1 flex-col p-4">
        <div class="pt-3 text-center">
            <span class="mx-auto flex size-[84px] items-center justify-center rounded-full bg-ok-tint">
                <span class="flex size-[60px] items-center justify-center rounded-full bg-ok text-white">@svg('lucide-check', 'size-8')</span>
            </span>
            <h1 class="mt-3 text-h1">QR dinas valid</h1>
            <p class="mt-1 text-ink-2">QR cocok dengan akun dan periode dinas Anda.</p>
        </div>

        <dl class="kartu mt-4 px-4 py-1">
            <div class="baris-data"><dt>Dibuat oleh</dt><dd>{{ $qr->pembuat->nama }} ({{ $qr->pembuat->labelPeran() }})</dd></div>
            <div class="baris-data"><dt>Karyawan</dt><dd>{{ $qr->karyawan->nama }}</dd></div>
            <div class="baris-data"><dt>Tujuan</dt><dd>{{ $qr->tujuanLengkap() }}</dd></div>
            <div class="baris-data"><dt>Periode</dt><dd>{{ \App\Support\Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai) }}</dd></div>
            <div class="baris-data"><dt>Keperluan</dt><dd>{{ $qr->keperluan }}</dd></div>
            <div class="baris-data"><dt>Status QR</dt><dd>{{ $status->label() }}</dd></div>
        </dl>

        <x-ui.alert ikon="focus" class="mt-4">Satu langkah lagi: verifikasi wajah. Presensi belum tercatat sebelum verifikasi berhasil.</x-ui.alert>

        <div class="mt-auto space-y-3 pt-6">
            <x-ui.button :href="route('m.presensi.scan', ['jenis' => $jenis->value, 'mode' => 'dinas'])" ikon="focus" :besar="true">Lanjut Face Scan</x-ui.button>
            <x-ui.button varian="sekunder" :href="route('m.presensi.index')" :besar="true">Batal</x-ui.button>
        </div>
    </div>
</x-layout.mobile>
