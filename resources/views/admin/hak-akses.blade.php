@php
    use App\Support\HakAkses;
    $sel = function (string $nilai): array {
        return match (true) {
            $nilai === HakAkses::TIDAK => ['netral', 'x'],
            in_array($nilai, ['Ya', 'Semua'], true) => ['ok', 'check'],
            default => ['info', 'check'],
        };
    };
@endphp

<x-layout.admin judul="Hak Akses" cari-petunjuk="Cari karyawan, NIK, atau No PO">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" ini="Hak Akses" />
    <h1 class="text-[28px] leading-9 font-bold">Hak Akses</h1>
    <p class="mb-4 max-w-[720px] text-ink-2">Batasan fitur untuk Karyawan, PIC, dan HR. Aturan ini ditegakkan oleh aplikasi di setiap halaman dan tindakan, bukan hanya disembunyikan dari menu.</p>

    <div class="mb-4 grid gap-4 lg:grid-cols-3">
        <x-ui.card judul="Karyawan">
            <p class="text-ink-2">Presensi dan pengajuan milik sendiri. Mengunduh QR dinas luar dari halaman QR Dinas Saya lalu mengunggahnya saat presensi.</p>
        </x-ui.card>
        <x-ui.card judul="PIC (atasan langsung)">
            <p class="text-ink-2">Bekerja pada lingkup timnya: memutus pengajuan tahap PIC, mengajukan dinas luar anggota tim, dan menerbitkan QR setelah HR menyetujui. Tidak mengelola akun dan pengaturan.</p>
        </x-ui.card>
        <x-ui.card judul="HR (akun tunggal)">
            <p class="text-ink-2">Satu-satunya akun HR. Melihat semua data, memberi keputusan akhir termasuk dinas luar, mengelola akun Karyawan dan PIC, serta pengaturan dan API payroll.</p>
        </x-ui.card>
    </div>

    @foreach ($matriks as $kelompok => $baris)
        <section class="kartu mb-4 overflow-hidden">
            <h2 class="px-5 pt-5 pb-3 text-h3 !font-bold">{{ $kelompok }}</h2>
            <x-ui.table :kepala="['Fitur', 'Karyawan', 'PIC', 'HR']">
                @foreach ($baris as $b)
                    <tr>
                        <td class="min-w-[280px]">{{ $b['fitur'] }}</td>
                        @foreach (['karyawan', 'pic', 'hr'] as $peran)
                            @php([$warna, $ikon] = $sel($b[$peran]))
                            <td><x-ui.badge :warna="$warna" :ikon="$ikon">{{ $b[$peran] }}</x-ui.badge></td>
                        @endforeach
                    </tr>
                @endforeach
            </x-ui.table>
        </section>
    @endforeach

    <x-ui.card judul="Aturan penting">
        <ol class="list-inside list-decimal space-y-1.5">
            <li>Akun HR bersifat tunggal: tidak ada jalur untuk membuat HR kedua, mengubah peran HR, atau menonaktifkannya.</li>
            <li>Presensi dinas luar harus diketahui perusahaan lebih dulu: PIC mengajukan, HR menyetujui, atasan menerbitkan QR, karyawan mengunduh QR lalu mengunggahnya di aplikasi, dan verifikasi wajah tetap wajib.</li>
            <li>PIC tidak dapat mengurus dinas luarnya sendiri. Untuk PIC, HR yang mengajukan (langsung disetujui) dan menerbitkan QR.</li>
            <li>Saat PIC sedang dinas luar, HR dapat membuat akun PIC pengganti dan memindahkan anggota tim ke PIC itu lewat Data Karyawan.</li>
        </ol>
    </x-ui.card>
</x-layout.admin>
