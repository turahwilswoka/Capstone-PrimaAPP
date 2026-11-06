import { kirim, diblokirBingkai, PESAN_BINGKAI } from './umum';

export function qrScan({ periksaUrl, jenis }) {
    return {
        status: 'memuat',
        galat: '',
        pemindai: null,

        async init() {
            window.addEventListener('pagehide', () => this.berhenti());
            if (diblokirBingkai('camera')) {
                this.status = 'galat';
                this.galat = PESAN_BINGKAI;
                return;
            }
            try {
                // Pustaka pemindai besar, jadi hanya dimuat di halaman ini.
                const { Html5Qrcode } = await import('html5-qrcode');
                this.pemindai = new Html5Qrcode('pembaca-qr', { verbose: false });
                await this.pemindai.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, (teks) => this.periksa(teks), () => {});
                this.status = 'mencari';
            } catch {
                this.status = 'galat';
                this.galat = 'Kamera tidak dapat dibuka. Periksa izin kamera, lalu coba lagi.';
            }
        },

        async periksa(token) {
            if (this.status === 'memeriksa') return;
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
        },
    };
}
