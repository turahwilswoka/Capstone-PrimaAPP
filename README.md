# Prima Presence

Presensi digital dan pengajuan lembur, izin, sakit, serta cuti untuk PT Prima Surface Indonesia: geofencing GPS, verifikasi wajah (simulasi), QR dinas luar, Surat Perintah Lembur (SPL), persetujuan berjenjang, dan rekap siap payroll.

## Persyaratan

Windows 10/11, XAMPP 8.2 (PHP 8.2 dan MariaDB), Node.js LTS, Composer, Git.

## Instalasi lingkungan

```powershell
winget install -e --id ApacheFriends.Xampp.8.2
winget install -e --id OpenJS.NodeJS.LTS
winget install -e --id Git.Git
```

1. Tambahkan `C:\xampp\php` ke PATH pengguna, lalu buka terminal baru.
2. Di `C:\xampp\php\php.ini`, aktifkan `gd`, `zip`, `intl`, `sqlite3`, dan ekstensi lain yang masih bertanda `;`. Pastikan `php -m` tidak menampilkan peringatan modul ganda.
3. Pasang Composer dari [getcomposer.org](https://getcomposer.org/download/).
4. Jalankan MySQL dari XAMPP Control Panel (Apache tidak diperlukan), lalu buat database:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "CREATE DATABASE IF NOT EXISTS prima_presence CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## Menjalankan

```powershell
composer install
npm install
npm --prefix realtime install
cp .env.example .env
cp realtime/.env.example realtime/.env
php artisan key:generate
php artisan migrate --seed
npm run dev:all
```

Semua perintah dijalankan dari folder `prima-presence`. Bila PowerShell menolak `npm` dengan pesan `npm.ps1 cannot be loaded`, pakai `npm.cmd` (contoh: `npm.cmd run dev:all`), atau izinkan skrip lokal untuk akun Anda dengan `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`.

Sebelum `dev:all`, isi `REALTIME_SECRET` dengan nilai acak yang **sama** di `.env` dan `realtime/.env`, dan isi `PAYROLL_API_KEY` di `.env`. Aplikasi terbuka di <http://localhost:8000>.

## Akun demo

Kata sandi semua akun: `Password123!`. Masuk dengan NIK atau email.

| Peran | Nama | Email | NIK |
|---|---|---|---|
| HR | Sari Wulandari | `hr@primasurface.test` | `EMP-2026-090` |
| PIC Produksi | Budi Santoso | `budi@primasurface.test` | `EMP-2026-002` |
| PIC Gudang | Ratna Kusuma | `ratna@primasurface.test` | `EMP-2026-003` |
| Karyawan | Andi Pratama | `andi@primasurface.test` | `EMP-2026-001` |
| Karyawan | Dewi Lestari | `dewi@primasurface.test` | `EMP-2026-014` |

Koordinat lokasi kerja adalah placeholder. Untuk mencoba presensi, login sebagai HR, buka **Pengaturan**, lalu tekan **Gunakan lokasi saya sekarang** pada Area Produksi A.

## Alur dinas luar (luar kota dan luar negeri)

Presensi dinas luar harus diketahui perusahaan lebih dulu:

1. **PIC mengajukan** dinas luar anggota timnya (menu *Pengajuan Dinas Luar*), sebelum berangkat.
2. **HR menyetujui**, menolak, atau mengembalikan untuk revisi. Dinas luar untuk PIC diajukan HR sendiri dan langsung disetujui.
3. Setelah disetujui, atasan langsung **menerbitkan QR** (menu *QR Dinas Luar*); karyawan diberi tahu.
4. Karyawan **mengunduh QR** di halaman *QR Dinas Saya* (aplikasi mobile), lalu **mengunggah gambarnya** di halaman Pindai QR (kamera tetap tersedia) dan memverifikasi wajah.

Coba cepat: login sebagai Andi (`andi@primasurface.test`), buka *QR Dinas Saya*, unduh QR `DL-2610-0007`, lalu unggah di *Presensi > Dinas luar? Unggah atau pindai QR*.

## Akun dan hak akses

- Akun **HR bersifat tunggal**: tidak dapat dibuat, diubah perannya, atau dinonaktifkan dari aplikasi.
- Hanya HR yang mengelola akun (*Data Karyawan*): membuat akun Karyawan dan PIC, serta memindahkan anggota tim ke PIC baru, misalnya saat PIC sedang dinas luar.
- Batasan fitur PIC, HR, dan Karyawan ada di halaman **Hak Akses** (menu admin). Isinya diuji otomatis terhadap rute sebenarnya.
- Dashboard memuat visualisasi **presensi per bulan** dengan pemilih bulan dan tren 6 bulan.

Data demo baru berisi dinas luar dengan semua status dan presensi 6 bulan. Pada database lama, jalankan `php artisan migrate` (data tetap) atau `php artisan migrate:fresh --seed` (data demo baru, **semua data terhapus**).

## Pratinjau di editor (ekstensi Mobile Preview)

Aplikasi bisa dibuka di ekstensi pratinjau ponsel (iframe). Cookie sesi memakai `SameSite=None; Secure; Partitioned` (di `.env`) agar login berjalan di iframe; browser menerima cookie `Secure` di `http://localhost` dan https, tetapi tidak di alamat LAN `http://192.168.x.x`. Iframe ekstensi tidak mengizinkan kamera dan lokasi, jadi Face Scan dan pindai QR harus dicoba di browser biasa; halaman Presensi menampilkan pesan "Diblokir pratinjau" bila dibuka di pratinjau.

## Menguji GPS di ponsel

Geolocation hanya berjalan di `localhost` atau https, bukan alamat LAN.

```powershell
winget install -e --id Cloudflare.cloudflared
npm run build
php artisan serve
cloudflared tunnel --url http://localhost:8000
```

Buka URL `https://...trycloudflare.com` di Chrome ponsel. Pakai `npm run build`, bukan `npm run dev`, agar aset ikut terbawa. Lewat tunnel, notifikasi memakai polling 30 detik.

## Tes

```powershell
php artisan test
```

Tes memakai SQLite in-memory dan tidak menyentuh database `prima_presence`.

## API payroll

```powershell
curl -H "X-API-Key: <PAYROLL_API_KEY>" "http://localhost:8000/api/v1/rekap?bulan=2026-11"
```

## Ekspor rekapitulasi (Excel)

Tombol **Ekspor Excel** di halaman Rekapitulasi dan Laporan mengunduh berkas `.xlsx` untuk bulan yang dipilih (HR: semua karyawan, PIC: timnya). Isinya tiga sheet:

- **Ringkasan**: enam kartu indikator, analisis singkat dalam kalimat, dan empat grafik (kehadiran per departemen, komposisi izin/sakit/cuti, jam lembur terbanyak, keterlambatan terbanyak).
- **Rekap Karyawan**: tabel per karyawan dengan filter, panel beku, penanda keterlambatan, batang data, dan baris total berupa rumus.
- **Analisis**: rekap per departemen, komposisi ketidakhadiran, serta peringkat lembur dan keterlambatan yang menjadi sumber grafik.

Berkas disusun oleh `app/Services/RekapExcel.php` (PhpSpreadsheet). Total dan analisis berupa rumus Excel, jadi ikut berubah bila angkanya diedit. Ekspor CSV untuk lembur dan izin tetap ada di halaman masing-masing; data payroll tetap lewat API di atas.

## Struktur folder

```
app/Enums, Models, Policies, Services    logika dan aturan bisnis
app/Http/Controllers, Requests, Middleware
resources/views/components               ui.*, layout.*, spl.letter
resources/views/mobile, admin, spl, auth
resources/js                             face-scan, qr-scan, realtime, upload, lembur-form
routes/web.php, api.php
database/migrations, seeders
realtime/                                layanan Node (Socket.IO)
docs/design, docs/KEPUTUSAN.md
tests/Feature
```

## Batasan purwarupa

1. Sisi karyawan adalah web mobile-first (390 px) di Chrome Android, bukan aplikasi native.
2. Verifikasi wajah adalah **simulasi**. Foto tidak dianalisis; hasilnya mengikuti pengaturan `face_sim`.
3. Deteksi mock location, Fake GPS, dan root tidak diimplementasikan.
4. Saldo cuti, rumus upah lembur, dan durasi minimal lembur tidak ada karena aturan perusahaan belum ditetapkan. Toleransi terlambat berawal 0 menit.
5. Geolocation butuh konteks aman: `http://localhost` boleh, `http://192.168.x.x` tidak.
