const MAKS_BERKAS = 5;
const MAKS_UKURAN = 5 * 1024 * 1024;
const TIPE_DIIZINKAN = ['application/pdf', 'image/jpeg', 'image/png'];

const labelTipe = (tipe) => ({ 'application/pdf': 'PDF', 'image/png': 'PNG', 'image/jpeg': 'JPG' })[tipe] ?? 'Berkas';

function labelUkuran(ukuran) {
    const kb = Math.ceil(ukuran / 1024);
    return kb >= 1024 ? `${(kb / 1024).toFixed(1).replace('.', ',')} MB` : `${kb} KB`;
}

/** FileList tidak dapat diubah, sehingga daftar dipegang di sini lalu disalin ke input lewat DataTransfer. */
export function unggahBukti(tersimpan = []) {
    return {
        tersimpan,
        hapusBukti: [],
        baru: [],
        pesan: '',

        get jumlah() {
            return this.tersimpan.length + this.baru.length;
        },
        get daftarBaru() {
            return this.baru.map((f) => ({ nama: f.name, info: `${labelTipe(f.type)} · ${labelUkuran(f.size)}` }));
        },

        pilih(e) {
            this.pesan = '';
            const dipilih = [...e.target.files];
            const sah = dipilih.filter((f) => TIPE_DIIZINKAN.includes(f.type) && f.size <= MAKS_UKURAN);
            if (sah.length < dipilih.length) {
                this.pesan = 'Sebagian berkas dilewati. Hanya PDF, JPG, atau PNG dengan ukuran maksimal 5 MB.';
            }

            const sisa = MAKS_BERKAS - this.jumlah;
            if (sah.length > sisa) {
                this.pesan = `Maksimal ${MAKS_BERKAS} berkas. Hanya ${sisa} berkas pertama yang diambil.`;
            }
            this.baru.push(...sah.slice(0, Math.max(0, sisa)));
            this.sinkron();
        },

        hapusBaru(i) {
            this.baru.splice(i, 1);
            this.pesan = '';
            this.sinkron();
        },

        hapusTersimpan(i) {
            this.hapusBukti.push(this.tersimpan[i].id);
            this.tersimpan.splice(i, 1);
        },

        sinkron() {
            const dt = new DataTransfer();
            this.baru.forEach((f) => dt.items.add(f));
            this.$refs.masukan.files = dt.files;
        },
    };
}
