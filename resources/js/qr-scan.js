import { kirim, diblokirBingkai, PESAN_BINGKAI } from './umum';

/**
 * Presensi dinas luar: QR dibaca dari gambar yang diunggah (diunduh karyawan dari QR Dinas Saya)
 * atau langsung dari kamera. Unggah tidak butuh izin kamera, sehingga tetap berfungsi di pratinjau iframe.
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

        async ambilPemindai() {
            if (!this.pemindai) {
                // Pustaka pemindai besar, jadi hanya dimuat di halaman ini.
                const { Html5Qrcode } = await import('html5-qrcode');
                this.pemindai = new Html5Qrcode('pembaca-qr', { verbose: false });
            }
            return this.pemindai;
        },

        async mulaiKamera() {
            try {
                const pemindai = await this.ambilPemindai();
                await pemindai.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, (teks) => this.dariKamera(teks), () => {});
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

            const kameraSedangAktif = this.kameraAktif;
            this.galat = '';
            this.status = 'memeriksa';
            await this.berhenti();

            try {
                const pemindai = await this.ambilPemindai();
                await this.kirimToken(await pemindai.scanFile(berkas, false));
            } catch {
                this.status = 'galat';
                this.galat = 'QR tidak terbaca pada gambar ini. Pakai gambar QR utuh yang diunduh dari QR Dinas Saya.';
                if (kameraSedangAktif) {
                    const pesan = this.galat;
                    await this.mulaiKamera();
                    this.galat = pesan;
                }
            }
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

        async berhenti() {
            try {
                if (this.pemindai?.isScanning) {
                    await this.pemindai.stop();
                }
            } catch {
                // Kamera mungkin sudah dilepas saat halaman ditutup.
            }
            this.kameraAktif = false;
        },
    };
}
