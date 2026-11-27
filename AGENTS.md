# Prima Presence: panduan singkat

Presensi dan pengajuan untuk PT Prima Surface Indonesia. Spesifikasi lengkap: `../PROMPT_Antigravity_PrimaPresence.md`. Semua teks antarmuka berbahasa Indonesia.

## Stack
Laravel 12 (PHP 8.2), MySQL XAMPP (`prima_presence`), Blade + Tailwind v4 + Alpine, Vite, Node `realtime/` (Express + Socket.IO), dompdf, bacon-qr-code, html5-qrcode, Lucide. Tes: PHPUnit dengan SQLite in-memory.

## Perintah
- `npm run dev:all`: server Laravel, Vite, dan realtime
- `php artisan test`: semua tes
- `php artisan migrate:fresh --seed`: data contoh
- `npm run build`: aset produksi
- `vendor\bin\pint`: format PHP

## Struktur
- `app/Enums`: status, label, ikon, warna (tanpa pemetaan ganda)
- `app/Services`: logika bisnis; `AlurPersetujuan` satu mesin status untuk lembur, izin, dan dinas luar (kontrak `Models\Contracts\Pengajuan`)
- `app/Http/{Controllers,Requests,Middleware}`, `app/Policies`, `app/Models`
- `resources/views/components`: `ui.*`, `layout.*`, `spl.letter`
- `resources/views/{mobile,admin,spl,auth}`, `resources/js`, `realtime/`
- `docs/design`: acuan visual; `docs/KEPUTUSAN.md`: keputusan saat ambigu

## Aturan
- Prioritas konflik: aturan bisnis bagian 5 dan 6, lalu gambar `docs/design/hifi`, lalu sisanya.
- Controller tipis, validasi di `FormRequest`, otorisasi di `Policy`, enum untuk semua status.
- Satu tanggung jawab per berkas, sebagian besar di bawah 120 baris. Tanpa kode mati. Komentar hanya untuk "mengapa".
- Hindari N+1: `preventLazyLoading` aktif di luar produksi.
- `riwayat_persetujuan` hanya bertambah. Berkas lewat `SecureFile` dan rute terotorisasi.
- Kegagalan layanan Node tidak boleh menggagalkan request.
- Dinas luar: PIC mengajukan, HR memutus, QR hanya dari dinas disetujui. Akun HR tunggal; hanya HR mengelola akun.
- `app/Support/HakAkses.php` adalah sumber halaman Hak Akses dan diuji terhadap rute; ubah keduanya bersamaan.
- Token warna hanya dari `resources/css/app.css`. Emas hanya aksen, bukan teks. Tanpa gradien atau animasi dekoratif.
- Jangan menambah saldo cuti, rumus upah, deteksi Fake GPS, biometrik nyata, atau aplikasi native.
