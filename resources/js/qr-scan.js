import { kirim, diblokirBingkai, PESAN_BINGKAI } from './umum';

/**
 * Presensi dinas luar: QR dibaca dari gambar yang diunggah (diunduh karyawan dari QR Dinas Saya)
 * atau langsung dari kamera. Unggah tidak butuh izin kamera, sehingga tetap berfungsi di pratinjau iframe.
 *
 * Pembacaan berkas memakai instance pemindai tersendiri pada elemen tersembunyi, terpisah dari kamera.
 * Memakai satu instance untuk keduanya membuat stop() melempar galat DOM setelah pembacaan berkas gagal,
 * sehingga unggahan berikutnya yang benar ikut gagal ("ongoing camera scan").
 */
export function qrScan({ periksaUrl, jenis }) {
    return {
        status: 'memuat',
        galat: '',
        pemindai: null,
        kameraAktif: false,

        async init() {
            window.addEventListener('pagehide', () => this.berhenti());

            if (diblokirBingkai('camera')) {
                this.status = 'galat';
                this.galat = `${PESAN_BINGKAI} Anda tetap dapat mengunggah gambar QR.`;
                return;
            }

            await this.mulaiKamera();
        },

        async mulaiKamera() {
            try {
                // Pustaka pemindai besar, jadi hanya dimuat di halaman ini.
                const { Html5Qrcode } = await import('html5-qrcode');
                this.pemindai = new Html5Qrcode('pembaca-qr', { verbose: false });
                await this.pemindai.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, (teks) => this.dariKamera(teks), () => {});
                this.kameraAktif = true;
                this.status = 'mencari';
            } catch {
                this.status = 'galat';
                this.galat = 'Kamera tidak dapat dibuka. Periksa izin kamera, atau unggah gambar QR.';
            }
        },

        dariKamera(token) {
            if (this.status !== 'memeriksa') {
                this.kirimToken(token);
            }
        },

        async unggah(e) {
            const berkas = e.target.files?.[0];
            e.target.value = '';
            if (!berkas) return;

            this.galat = '';
            this.status = 'memeriksa';

            let token;
            try {
                token = await this.bacaBerkas(berkas);
            } catch {
                // Kamera (bila aktif) tetap berjalan, jadi pengguna dapat memilih gambar lain atau memindai langsung.
                this.status = this.kameraAktif ? 'mencari' : 'galat';
                this.galat = 'QR tidak terbaca pada gambar ini. Pakai gambar QR utuh yang diunduh dari QR Dinas Saya.';
                return;
            }

            await this.kirimToken(token);
        },

        /**
         * Pembaca (ZXing) kesulitan pada gambar yang modul QR-nya jauh lebih besar dari beberapa piksel, padahal QR-nya valid.
         * Karena itu gambar diperkecil dulu dan dicoba pada beberapa ukuran; ukuran asli menjadi upaya terakhir.
         */
        async bacaBerkas(berkas) {
            const { Html5Qrcode } = await import('html5-qrcode');
            const pembaca = new Html5Qrcode('pembaca-berkas', { verbose: false });
            let galatTerakhir = new Error('QR tidak terbaca');
            try {
                for (const sisi of [480, 360, 640, 240, null]) {
                    try {
                        return await pembaca.scanFile(sisi ? await this.perkecil(berkas, sisi) : berkas, false);
                    } catch (g) {
                        galatTerakhir = g;
                    }
                }
                throw galatTerakhir;
            } finally {
                try {
                    pembaca.clear();
                } catch {
                    // Elemen sudah bersih; tidak ada yang perlu dilepas.
                }
            }
        },

        async perkecil(berkas, sisiMaks) {
            const gambar = await createImageBitmap(berkas);
            const skala = Math.min(1, sisiMaks / Math.max(gambar.width, gambar.height));
            const lebar = Math.max(1, Math.round(gambar.width * skala));
            const tinggi = Math.max(1, Math.round(gambar.height * skala));
            const kanvas = document.createElement('canvas');
            kanvas.width = lebar;
            kanvas.height = tinggi;
            const konteks = kanvas.getContext('2d');
            konteks.fillStyle = '#fff';
            konteks.fillRect(0, 0, lebar, tinggi);
            konteks.imageSmoothingQuality = 'high';
            konteks.drawImage(gambar, 0, 0, lebar, tinggi);
            gambar.close?.();
            const blob = await new Promise((selesai) => kanvas.toBlob(selesai, 'image/png'));

            return new File([blob], 'qr.png', { type: 'image/png' });
        },

        async kirimToken(token) {
            this.status = 'memeriksa';
            await this.berhenti();
            try {
                const respons = await kirim(periksaUrl, { token, jenis });
                window.location.href = (await respons.json()).tautan;
            } catch {
                this.status = 'galat';
                this.galat = 'Koneksi terputus. QR belum diperiksa.';
            }
        },

        /** Kamera sedang memindai atau dijeda; getState() adalah status resmi pustaka (2 = memindai, 3 = dijeda). */
        kameraBerjalan() {
            return this.pemindai !== null && [2, 3].includes(this.pemindai.getState());
        },

        async berhenti() {
            try {
                if (this.kameraBerjalan()) {
                    await this.pemindai.stop();
                }
            } catch {
                // Kamera mungkin sudah dilepas saat halaman ditutup.
            }
            this.kameraAktif = false;
        },
    };
}
