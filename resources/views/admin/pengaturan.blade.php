<x-layout.admin judul="Pengaturan">
    <x-admin.remah induk="Dashboard" :induk-url="route('admin.dashboard')" ini="Pengaturan" />
    <h1 class="mb-4 text-[28px] leading-9 font-bold">Pengaturan</h1>

    <div class="grid items-start gap-4 xl:grid-cols-[1fr_1.4fr]">
        <form method="post" action="{{ route('admin.pengaturan.update') }}" class="kartu space-y-4 p-5">
            @csrf
            @method('PUT')
            <h2 class="text-h3 !font-bold">Aturan presensi dan persetujuan</h2>
            <x-ui.input label="Toleransi terlambat (menit)" name="toleransi_menit" type="number" min="0" max="240" :wajib="true" :nilai="$nilai['toleransi_menit'] ?? 0" petunjuk="Terlambat bila masuk setelah 08:00 ditambah toleransi." />
            <x-ui.select label="Alur persetujuan" name="alur_persetujuan" :wajib="true" :nilai="$nilai['alur_persetujuan'] ?? 'pic_hr'" :pilihan="['pic_hr' => 'Karyawan → PIC → HR', 'hr_saja' => 'Karyawan → HR']" />
            <x-ui.select label="Hasil verifikasi wajah" name="face_sim" :wajib="true" :nilai="$nilai['face_sim'] ?? 'berhasil'" :pilihan="['berhasil' => 'Selalu berhasil', 'gagal' => 'Selalu gagal', 'acak' => 'Acak']" petunjuk="Mode simulasi. Verifikasi wajah belum memakai biometrik." />
            <div class="flex justify-end"><x-ui.button type="submit">Simpan Pengaturan</x-ui.button></div>
        </form>

        <div class="space-y-4">
            @foreach ($daftarLokasi as $l)
                <form method="post" action="{{ route('admin.lokasi.update', $l) }}" class="kartu space-y-3 p-5" x-data="gunakanLokasiSaya(@js((string) $l->latitude), @js((string) $l->longitude))">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-h3 !font-bold">{{ $l->nama }}</h2>
                        <label class="flex min-h-11 items-center gap-2">
                            <input type="checkbox" name="aktif" value="1" @checked($l->aktif) class="size-5 accent-blue"> Aktif
                        </label>
                    </div>
                    <x-admin.kolom-lokasi :nama="$l->nama" :radius="$l->radius_m" :id="$l->id_lokasi" />
                    <div class="flex flex-wrap justify-end gap-2">
                        <x-ui.button varian="sekunder" ikon="map-pin" @click="ambil()" ::disabled="memuat">Gunakan lokasi saya sekarang</x-ui.button>
                        <x-ui.button type="submit">Simpan Lokasi</x-ui.button>
                    </div>
                </form>
            @endforeach

            <form method="post" action="{{ route('admin.lokasi.store') }}" class="kartu space-y-3 p-5" x-data="gunakanLokasiSaya(@js(old('latitude', '')), @js(old('longitude', '')))">
                @csrf
                <h2 class="text-h3 !font-bold">Tambah lokasi kerja</h2>
                <x-admin.kolom-lokasi :nama="old('nama', '')" :radius="old('radius_m', 25)" id="baru" />
                @error('nama')<p class="text-label text-bad-ink">{{ $message }}</p>@enderror
                @error('radius_m')<p class="text-label text-bad-ink">{{ $message }}</p>@enderror
                @error('latitude')<p class="text-label text-bad-ink">{{ $message }}</p>@enderror
                @error('longitude')<p class="text-label text-bad-ink">{{ $message }}</p>@enderror
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button varian="sekunder" ikon="map-pin" @click="ambil()" ::disabled="memuat">Gunakan lokasi saya sekarang</x-ui.button>
                    <x-ui.button type="submit" varian="sekunder" ikon="plus">Tambah Lokasi</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layout.admin>
