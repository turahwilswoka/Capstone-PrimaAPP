import { kirim, diblokirBingkai, PESAN_BINGKAI } from './umum';

const OPSI_LOKASI = { enableHighAccuracy: true, timeout: 10000 };
const LEBAR_MAKS = 640;
const JEDA_STABIL_MS = 1500;

const posisi = () => new Promise((ok, gagal) => navigator.geolocation.getCurrentPosition(ok, gagal, OPSI_LOKASI));

async function statusIzin(nama) {
    try {
        return (await navigator.permissions.query({ name: nama })).state;
    } catch {
        // Browser yang belum mendukung kueri izin kamera diperlakukan seperti belum pernah ditanya.
        return 'prompt';
    }
}

export function halamanPresensi({ cekUrl, scanUrl, pindaiUrl, jenisAwal, sudah }) {
    return {
        jenis: jenisAwal,
        izinKamera: 'memeriksa',
        izinLokasi: 'memeriksa',
        area: null,
        memeriksaArea: false,
        konteksAman: window.isSecureContext,
        diblokir: diblokirBingkai('camera') || diblokirBingkai('geolocation'),
        pesanBingkai: PESAN_BINGKAI,
        sudah,

        async init() {
            if (this.diblokir) {
                this.izinKamera = this.izinLokasi = 'diblokir';
                return;
            }
            if (!this.konteksAman) {
                this.izinKamera = this.izinLokasi = 'prompt';
                return;
            }
            this.izinKamera = await statusIzin('camera');
            this.izinLokasi = await statusIzin('geolocation');
            if (this.izinLokasi === 'granted') {
                this.mintaLokasi();
            }
        },

        async mintaKamera() {
            try {
                const aliran = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                aliran.getTracks().forEach((t) => t.stop());
                this.izinKamera = 'granted';
            } catch {
                this.izinKamera = 'denied';
            }
        },

        async mintaLokasi() {
            this.memeriksaArea = true;
            try {
                const p = await posisi();
                this.izinLokasi = 'granted';
                const respons = await kirim(cekUrl, { lat: p.coords.latitude, lng: p.coords.longitude });
                this.area = await respons.json();
            } catch (e) {
                this.izinLokasi = e?.code === 1 ? 'denied' : this.izinLokasi;
                this.area = { galat: true };
            } finally {
                this.memeriksaArea = false;
            }
        },

        get sudahTercatat() {
            return this.sudah[this.jenis] ?? null;
        },

        get bisaMulai() {
            return this.izinKamera === 'granted' && this.izinLokasi === 'granted' && this.area?.sah === true && !this.sudahTercatat;
        },

        mulai() {
            if (this.bisaMulai) {
                window.location.href = `${scanUrl}?jenis=${this.jenis}`;
            }
        },

        pindaiQr() {
            window.location.href = `${pindaiUrl}?jenis=${this.jenis}`;
        },
    };
}

export function faceScan({ kirimUrl, jenis, mode, kembaliUrl }) {
    return {
        fase: 'memuat',
        progres: 0,
        galat: '',
        aliran: null,
        lokasi: null,

        async init() {
            window.addEventListener('pagehide', () => this.matikan());
            if (diblokirBingkai('camera') || (mode !== 'dinas' && diblokirBingkai('geolocation'))) {
                return this.tampilkanGalat(PESAN_BINGKAI);
            }
            try {
                if (mode !== 'dinas') {
                    this.lokasi = await posisi();
                }
            } catch {
                return this.tampilkanGalat('Lokasi tidak terbaca. Periksa izin lokasi, lalu coba lagi.');
            }

            try {
                this.aliran = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                this.$refs.video.srcObject = this.aliran;
                await this.$refs.video.play();
            } catch {
                return this.tampilkanGalat('Kamera tidak dapat dibuka. Periksa izin kamera, lalu coba lagi.');
            }

            this.fase = 'mencari';
            // Simulasi: wajah dianggap terdeteksi setelah video aktif stabil, tanpa analisis gambar.
            setTimeout(() => {
                this.fase = 'terdeteksi';
                setTimeout(() => this.verifikasi(), 500);
            }, JEDA_STABIL_MS);
        },

        ambilFrame() {
            const video = this.$refs.video;
            const skala = Math.min(1, LEBAR_MAKS / video.videoWidth);
            const kanvas = document.createElement('canvas');
            kanvas.width = Math.round(video.videoWidth * skala);
            kanvas.height = Math.round(video.videoHeight * skala);
            kanvas.getContext('2d').drawImage(video, 0, 0, kanvas.width, kanvas.height);
            return new Promise((selesai) => kanvas.toBlob(selesai, 'image/jpeg', 0.8));
        },

        async verifikasi() {
            this.fase = 'verifikasi';
            const foto = await this.ambilFrame();
            this.matikan();
            const penghitung = setInterval(() => (this.progres = Math.min(90, this.progres + 15)), 150);

            const data = new FormData();
            data.append('jenis', jenis);
            data.append('mode', mode);
            data.append('foto', foto, 'wajah.jpg');
            if (this.lokasi) {
                data.append('lat', this.lokasi.coords.latitude);
                data.append('lng', this.lokasi.coords.longitude);
            }

            try {
                const respons = await kirim(kirimUrl, data);
                const hasil = await respons.json();
                if (hasil.tautan) {
                    this.progres = 100;
                    window.location.href = hasil.tautan;
                    return;
                }
                this.tampilkanGalat(hasil.message ?? 'Presensi gagal dikirim.');
            } catch {
                this.tampilkanGalat('Koneksi terputus. Presensi belum tercatat.');
            } finally {
                clearInterval(penghitung);
            }
        },

        tampilkanGalat(pesan) {
            this.matikan();
            this.fase = 'galat';
            this.galat = pesan;
        },

        matikan() {
            this.aliran?.getTracks().forEach((t) => t.stop());
            this.aliran = null;
        },

        batal() {
            this.matikan();
            window.location.href = kembaliUrl;
        },
    };
}
