import '@fontsource-variable/inter';
import '@fontsource/barlow-condensed/800.css';
import Alpine from 'alpinejs';
import { pasangPerilakuUmum, pilihTanggal, jamBerjalan, zoomSurat, formatJam, gunakanLokasiSaya, kirimQr, unduhQrPng } from './umum';
import { halamanPresensi, faceScan } from './face-scan';
import { qrScan } from './qr-scan';
import { mulaiRealtime } from './realtime';
import { unggahBukti } from './upload';
import { lemburForm } from './lembur-form';

Alpine.store('toast', {
    daftar: [],
    tampil(pesan) {
        const id = Date.now() + Math.random();
        this.daftar.push({ id, pesan });
        setTimeout(() => (this.daftar = this.daftar.filter((t) => t.id !== id)), 4000);
    },
});

Alpine.data('pilihTanggal', pilihTanggal);
Alpine.data('jamBerjalan', jamBerjalan);
Alpine.data('zoomSurat', zoomSurat);
Alpine.data('gunakanLokasiSaya', gunakanLokasiSaya);
Alpine.data('halamanPresensi', halamanPresensi);
Alpine.data('faceScan', faceScan);
Alpine.data('qrScan', qrScan);
Alpine.data('unggahBukti', unggahBukti);
Alpine.data('lemburForm', lemburForm);

window.Alpine = Alpine;
window.formatJam = formatJam;
window.kirimQr = kirimQr;
window.unduhQrPng = unduhQrPng;

pasangPerilakuUmum();
Alpine.start();
mulaiRealtime();
