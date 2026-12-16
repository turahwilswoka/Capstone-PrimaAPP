# Keputusan saat prompt ambigu

Satu baris per keputusan. Pedoman: opsi paling sederhana yang konsisten dengan aturan bisnis.

- Folder `design-reference/` tidak ada; `hifi/`, `lofi/`, `logo/`, dan `README.md` berada di root workspace, lalu dipindahkan ke `docs/design/`.
- Composer tidak tersedia di winget, dan skrip installer ditolak pemeriksa izin; `composer.phar` diunduh dari getcomposer.org dan diverifikasi SHA-256.
- Regex ekstensi pada bagian 4.3 menggandakan `mysqli` dan `openssl` di `php.ini` XAMPP; dua baris itu dikembalikan agar PHP tanpa peringatan.
- Nomor contoh seed (`LMB-2610-...`) dipertahankan sesuai prompt walau tanggalnya relatif terhadap `now()`; pengajuan baru memakai bulan berjalan (`LMB-2611-0001`).
- Daftar lokasi di seed berisi 4 lokasi aktif karena desain memakai Area Finishing, Gudang Material, dan Area Pengecatan; prompt hanya menyebut Area Produksi A.
- Desain memakai PIC "Rina Wijaya" untuk Dewi, prompt hanya menetapkan dua PIC; Dewi diletakkan di bawah Budi Santoso.
- Desain memakai "Maya Putri" dan "Maya Sari"; keduanya dibuat sebagai karyawan berbeda.
- Keterangan contoh pada desain ("Jadwal kerja (contoh)", "QR contoh", "data contoh", anotasi papan Hi-Fi) tidak ditampilkan karena aplikasi memakai data sungguhan.
- Keterlambatan dibandingkan per menit (08:00:30 belum terlambat), sama dengan ketelitian jam yang dilihat karyawan.
- BR-01 berlaku juga untuk presensi dinas luar; kolom `terlambat` tetap dihitung, tetapi tampilan memprioritaskan tanda "Dinas Luar".
- `latitude` dan `longitude` presensi boleh kosong karena presensi dinas tidak memakai koordinat perangkat (6.4).
- Penolakan bisnis presensi dibalas HTTP 200 dengan `ok:false`, bukan 422, karena browser mencatat setiap respons 4xx sebagai galat konsol.
- Filter tanggal daftar pengajuan memakai tanggal diajukan, sehingga angka tab sama dengan grafik per bulan di dashboard.
- Tab status "Semua" berawal dari bulan berjalan; pengajuan bulan lalu tampil setelah rentang tanggal diubah.
- Karyawan tanpa atasan langsung masuk tahap HR agar pengajuannya tidak tertahan tanpa pemutus.
- Lembur dadakan tidak punya isian jenis hari pada desain; nilainya diturunkan dari tanggal (Sabtu dan Minggu = hari libur).
- Jam memakai input teks berpola JJ:MM karena input `time` mengikuti format 12 jam pada sebagian perangkat, sedangkan prompt meminta 24 jam.
- Tanggal memakai input `date` asli yang dilapisi teks format Indonesia, sehingga tetap memakai pemilih tanggal perangkat.
- Draf boleh belum lengkap: lembur wajib No PO, lokasi, dan jenis hari; izin wajib jenis. Pengiriman memvalidasi semuanya.
- Nomor izin diterbitkan ulang bila jenis diganti saat revisi, karena prefiks nomor mengikuti jenis.
- Langkah 3 wizard lembur tidak memiliki "Unduh PDF" dan "Perbesar" seperti desain, karena SPL hanya tersedia untuk status selain draf (6.8); halaman SPL setelah terkirim menyediakan keduanya.
- Desain tidak menunjukkan pintu masuk ke formulir lembur dadakan; tombol "Lembur Dadakan" ditambahkan di atas tombol "Ajukan Lembur".
- Chip "Kamera aktif" tetap tampil saat verifikasi mengikuti desain, walau kamera sudah dilepas setelah foto diambil.
- Kolom "Catatan pengajuan" tidak punya isian pada formulir; kartu itu hanya tampil bila riwayat karyawan memuat catatan (data seed).
- Tabel 6.1 memberi PIC akses rekap tim, sedangkan 6.8 menempatkan Rekap pada menu HR; menu PIC tetap sesuai desain dan rekap serta presensi tim dibuka lewat tombol di Tim Saya.
- Dropdown "Periode" dashboard berisi Hari ini dan Hari kerja sebelumnya; desain hanya menampilkan satu nilai.
- Dialog dan lembar bawah memakai elemen `<dialog>` bawaan browser agar fokus terjebak dan Esc berfungsi tanpa pustaka tambahan.
- Layanan realtime dilewati untuk sisa request setelah gagal sekali, agar penolakan koneksi tidak menunda pengguna per penerima notifikasi.
- Cookie sesi `SameSite=None; Secure; Partitioned` agar login berjalan di iframe ekstensi pratinjau; CSRF token Laravel tetap melindungi form.
- Kamera dan lokasi yang diblokir iframe dideteksi lewat `featurePolicy`, dengan pesan untuk membuka aplikasi di browser biasa.
- Fokus awal diatur JavaScript, bukan atribut `autofocus`, karena atribut itu diblokir dan dicatat sebagai galat di iframe lintas situs.
- Ketersediaan layanan Node diperiksa server (cache 30 detik); bila mati, halaman tidak mencoba menyambung sehingga konsol tetap bersih.
- Pencarian di daftar pengajuan mencakup semua bulan kecuali rentang tanggal diisi; tanpa pencarian, bawaan tetap bulan berjalan.
- Membuka halaman detail menandai notifikasi yang menuju halaman itu sebagai dibaca, sehingga banner lembur dadakan hilang.
- Atasan yang nonaktif atau bukan PIC lagi dianggap tidak ada: pengajuan langsung ke HR agar tidak tersangkut.
- QR dinas tidak boleh berakhir sebelum hari ini.
- Lewat tunnel https, klien tidak menghubungi layanan Node di alamat http karena diblokir browser; lonceng memakai polling.

## Perbaikan sesuai catatan bimbingan (26 November 2026)

- Dinas luar memakai mesin status yang sama dengan lembur dan izin lewat kontrak `Pengajuan`; pengajuannya tidak melewati PIC karena pengajunya sudah atasan langsung.
- Dinas luar untuk PIC diajukan HR dan langsung disetujui, karena atasan PIC adalah HR dan PIC tidak boleh mengurus dinasnya sendiri (BR-05 berlaku juga untuk PIC).
- Tanggal berangkat tidak boleh sebelum hari ini: perusahaan harus tahu lebih dulu. Dinas yang sudah disetujui tetap tidak dapat diberi QR bila periodenya sudah berakhir.
- Dua dinas luar dengan periode bertumpang tindih untuk karyawan yang sama ditolak selama salah satunya masih berjalan (draf, menunggu HR, disetujui, atau dikembalikan).
- Token QR kini disimpan terenkripsi (kolom `token_terenkripsi`) agar karyawan dapat mengunduh ulang; pencarian tetap lewat `token_hash`. Ini menggantikan keputusan semula bahwa QR hanya tampil sekali. QR lama tanpa token tetap berlaku, tetapi tidak dapat diunduh.
- QR hanya dapat diterbitkan sekali per dinas selama masih aktif; menerbitkan ulang butuh pencabutan QR lama. Pencabutan memberi tahu karyawan.
- Karyawan mengunduh QR sebagai PNG (dibuat di browser, dengan tepi putih agar terbaca saat diunggah), lalu mengunggahnya; kamera tetap tersedia sebagai cadangan. Unggah tidak butuh izin kamera, sehingga berfungsi di pratinjau iframe.
- Akun HR tunggal ditegakkan di formulir dan validasi aplikasi (tidak ada jalur membuat HR kedua), bukan di basis data, agar notifikasi tetap menjangkau semua akun HR bila kelak ada lebih dari satu.
- PIC dengan anggota tim aktif tidak dapat dinonaktifkan atau diturunkan menjadi karyawan sebelum timnya dipindahkan, agar tidak ada karyawan tanpa atasan.
- Saat membuat atau mengubah akun PIC, HR dapat memindahkan karyawan ke PIC itu. Ini cara PIC pengganti dibuat saat PIC lama sedang dinas luar, karena PIC baru tanpa tim tidak dapat menerbitkan QR untuk siapa pun.
- HR dapat melihat dan mencabut semua QR; PIC hanya QR yang ia terbitkan. HR tidak dapat menerbitkan QR untuk karyawan biasa.
- Visualisasi presensi bulanan menghitung presensi masuk pada hari kerja Senin sampai Jumat tanpa kalender libur, terhadap jumlah karyawan aktif saat ini; bulan lampau dengan tim yang berbeda hanya perkiraan.
- Halaman Hak Akses dibaca oleh PIC dan HR, dan matriksnya diuji terhadap rute sebenarnya agar tidak menyimpang.

## Ekspor rekapitulasi menjadi Excel (27 November 2026)

- Ekspor rekapitulasi bulanan berubah dari CSV menjadi `.xlsx` bergaya dengan grafik, karena CSV tidak dapat memuat format maupun grafik. Ekspor CSV lembur dan izin tidak diubah karena tidak diminta.
- Memakai PhpSpreadsheet karena hanya pustaka ini yang menulis grafik Excel asli dari PHP; grafik tetap dapat diedit di Excel.
- Total, persentase, dan rekap per departemen ditulis sebagai rumus Excel; peringkat 10 teratas dan kalimat analisis berupa nilai tetap pada saat berkas dibuat.
- % Kehadiran = hari hadir ÷ hari kerja Senin–Jumat (tanpa kalender libur) sampai hari ini untuk bulan berjalan; bulan depan tidak dihitung. Sama dengan asumsi dashboard bulanan.
- Grafik yang datanya kosong diganti keterangan singkat agar tidak ada grafik hampa.
- Semua teks ditulis sebagai string, sehingga nama berawalan `=` tidak pernah dibaca sebagai rumus (pengganti perlindungan CSV).
- Parameter `bulan` ekspor kini ditolak bila bukan 01–12 dan kembali ke bulan berjalan.

## Hasil audit menyeluruh (16 Desember 2026)

- Middleware `peran` dijalankan sebelum pengikatan model rute, sehingga peran yang tidak berhak mendapat 403 untuk semua ID; sebelumnya ID yang tidak ada memberi 404 dan ID yang ada memberi 403, sehingga keberadaan data dapat ditebak.
- Pembacaan QR dari gambar memakai instance pemindai terpisah dari kamera. Satu instance untuk keduanya membuat unggahan yang benar setelah gambar salah ikut gagal ("ongoing camera scan").
- Gambar QR diperkecil (480, 360, 640, 240 px, lalu ukuran asli) sebelum dibaca. Pembaca ZXing pada ukuran asli (modul sekitar 24 px) gagal pada 3 dari 60 QR valid; dengan pengecilan 60 dari 60 terbaca dengan isi benar.
- Pembaruan dependensi dalam batas versi (Laravel 12.77, Symfony 7.4.26, Guzzle, Carbon, PhpSpreadsheet 5.13) menutup 47 advisori keamanan; paket npm (`ws`, `engine.io`) diperbarui sehingga `npm audit` bersih.
- Tombol ekspor pada halaman Lembur dan Izin berlabel "Ekspor CSV" agar tidak tertukar dengan "Ekspor Excel" pada Rekapitulasi.
