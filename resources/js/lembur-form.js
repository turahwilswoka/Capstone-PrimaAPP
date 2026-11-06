import { kirim } from './umum';

const MAKS_JADWAL = 8;
const POLA_JAM = /^([01]\d|2[0-3]):[0-5]\d$/;

export function lemburForm({ awal, galatServer, pratinjauUrl }) {
    const barisKosong = () => ({ tanggal: '', jam_mulai: '17:00', jam_selesai: '20:00' });

    return {
        langkah: 1,
        data: { no_po: awal.no_po, id_lokasi: String(awal.id_lokasi ?? ''), jenis_hari: awal.jenis_hari, uraian: awal.uraian ?? '' },
        jadwal: awal.jadwal?.length ? awal.jadwal : [barisKosong()],
        galat: galatServer,
        htmlSurat: '',
        memuatSurat: false,
        aksi: 'kirim',
        maks: MAKS_JADWAL,

        init() {
            // Tampilkan langkah pertama yang bermasalah setelah validasi server gagal.
            const kunci = Object.keys(this.galat);
            if (kunci.some((k) => ['no_po', 'id_lokasi', 'jenis_hari', 'uraian'].includes(k))) {
                this.langkah = 1;
            } else if (kunci.length) {
                this.langkah = 2;
            }
        },

        get judulLangkah() {
            return ['Informasi lembur', 'Jadwal lembur', 'Pratinjau dan kirim'][this.langkah - 1];
        },

        pesan(kunci) {
            return this.galat[kunci]?.[0] ?? '';
        },

        tambahBaris() {
            if (this.jadwal.length < MAKS_JADWAL) {
                this.jadwal.push(barisKosong());
            }
        },

        hapusBaris(i) {
            this.jadwal.splice(i, 1);
            this.galat = {};
        },

        periksaLangkah1() {
            const galat = {};
            if (!this.data.no_po) galat.no_po = ['No PO wajib diisi.'];
            if (!this.data.id_lokasi) galat.id_lokasi = ['Lokasi kerja wajib diisi.'];
            if (!this.data.uraian.trim()) galat.uraian = ['Uraian tugas wajib diisi.'];
            this.galat = galat;
            return Object.keys(galat).length === 0;
        },

        periksaLangkah2() {
            const galat = {};
            if (!this.jadwal.length) galat.jadwal = ['Tambahkan minimal 1 jadwal lembur.'];
            this.jadwal.forEach((b, i) => {
                if (!b.tanggal) galat[`jadwal.${i}.tanggal`] = ['Tanggal wajib diisi.'];
                if (!POLA_JAM.test(b.jam_mulai)) galat[`jadwal.${i}.jam_mulai`] = ['Jam mulai harus berformat JJ:MM.'];
                if (!POLA_JAM.test(b.jam_selesai)) {
                    galat[`jadwal.${i}.jam_selesai`] = ['Jam selesai harus berformat JJ:MM.'];
                } else if (b.jam_selesai <= b.jam_mulai) {
                    galat[`jadwal.${i}.jam_selesai`] = ['Jam selesai harus setelah jam mulai.'];
                }
            });
            this.galat = galat;
            return Object.keys(galat).length === 0;
        },

        get barisBermasalah() {
            return new Set(Object.keys(this.galat).filter((k) => k.startsWith('jadwal.')).map((k) => k.split('.')[1])).size;
        },

        barisGalat(i) {
            return Object.keys(this.galat).some((k) => k.startsWith(`jadwal.${i}.`));
        },

        keLangkah1() {
            this.langkah = 1;
        },

        lanjutKeJadwal() {
            if (this.periksaLangkah1()) {
                this.langkah = 2;
            }
        },

        async lanjutKePratinjau() {
            if (!this.periksaLangkah2()) return;

            this.memuatSurat = true;
            const form = new FormData(this.$refs.form);
            form.delete('_method');
            form.set('aksi', 'kirim');
            const respons = await kirim(pratinjauUrl, form);
            this.memuatSurat = false;

            if (respons.status === 422) {
                this.galat = (await respons.json()).errors;
                this.init();
                return;
            }
            this.htmlSurat = await respons.text();
            this.langkah = 3;
        },

        kirimSebagai(aksi) {
            this.aksi = aksi;
            this.$nextTick(() => this.$refs.form.requestSubmit());
        },

        get ringkasanTanggal() {
            const urut = this.jadwal.map((b) => b.tanggal).filter(Boolean).sort();
            return urut.length ? `${urut[0]}|${urut[urut.length - 1]}` : '';
        },
    };
}
