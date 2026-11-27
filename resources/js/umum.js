const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** Kirim dengan token CSRF; 419 berarti sesi habis, jadi muat ulang agar pengguna login lagi. */
export async function kirim(url, body) {
    const adalahForm = body instanceof FormData;
    const respons = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': token(),
            'X-Requested-With': 'XMLHttpRequest',
            ...(adalahForm ? {} : { 'Content-Type': 'application/json' }),
        },
        body: adalahForm ? body : JSON.stringify(body ?? {}),
    });

    if (respons.status === 419) {
        window.location.reload();
    }

    return respons;
}

export const diDalamBingkai = window.self !== window.top;

/** Iframe tanpa atribut allow (mis. ekstensi pratinjau ponsel) mematikan kamera atau lokasi tanpa bisa diizinkan. */
export function diblokirBingkai(fitur) {
    return diDalamBingkai && document.featurePolicy?.allowsFeature(fitur) === false;
}

export const PESAN_BINGKAI = 'Pratinjau ini (iframe, misalnya ekstensi Mobile Preview) memblokir kamera dan lokasi. Buka aplikasi langsung di browser untuk memakai fitur ini.';

function bukaDialog(dialog) {
    dialog.showModal();
    dialog.querySelector('[data-fokus-awal]')?.focus();
}

export function pasangPerilakuUmum() {
    // Atribut autofocus diblokir (dan dicatat sebagai galat) di iframe lintas situs, jadi fokus awal diatur di sini.
    if (!diDalamBingkai) {
        document.querySelector('[data-fokus-awal]:not(dialog [data-fokus-awal])')?.focus();
    }

    document.addEventListener('click', (e) => {
        const buka = e.target.closest('[data-buka-dialog]');
        if (buka) {
            const dialog = document.getElementById(buka.dataset.bukaDialog);
            if (dialog) bukaDialog(dialog);
        }

        if (e.target.closest('[data-tutup-dialog]')) {
            e.target.closest('dialog')?.close();
        }

        if (e.target.closest('[data-cetak]')) {
            window.print();
        }
    });

    // Cegah kirim ganda dan tampilkan spinner. Ditunda satu tick agar nilai tombol pengirim ikut terkirim.
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset.terkirim) {
            e.preventDefault();
            return;
        }
        form.dataset.terkirim = '1';
        const tombol = e.submitter;
        setTimeout(() => {
            if (tombol) {
                tombol.disabled = true;
                tombol.querySelector('[data-spinner]')?.classList.remove('hidden');
            }
        });
    });

    // Tombol Kembali memulihkan halaman dari bfcache dengan tombol masih nonaktif.
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-terkirim]').forEach((form) => {
            delete form.dataset.terkirim;
            form.querySelectorAll('button:disabled[data-spinner-host]').forEach((b) => {
                b.disabled = false;
                b.querySelector('[data-spinner]')?.classList.add('hidden');
            });
        });
    });

    document.querySelectorAll('dialog[data-buka-otomatis]').forEach(bukaDialog);

    if (new URLSearchParams(window.location.search).has('cetak')) {
        window.addEventListener('load', () => window.print());
    }
}

const FORMAT_TANGGAL = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });

export function tampilkanTanggal(nilai) {
    if (!nilai) return '';
    const [t, b, h] = nilai.split('-').map(Number);
    return FORMAT_TANGGAL.format(new Date(t, b - 1, h)).replace('.', '');
}

/** Input date asli memakai format lokal perangkat; lapisan teks menjaga format Indonesia sesuai desain. */
export function pilihTanggal(awal = '') {
    return {
        nilai: awal ?? '',
        init() {
            this.$el.closest('form')?.addEventListener('reset', () => (this.nilai = awal ?? ''));
        },
        get tampil() {
            return tampilkanTanggal(this.nilai);
        },
        buka(e) {
            try {
                e.target.showPicker?.();
            } catch {
                // Sebagian browser menolak showPicker di luar gestur langsung; input tetap dapat diketik.
            }
        },
    };
}

export function jamBerjalan() {
    const jam = () => new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
    return {
        teks: jam(),
        init() {
            this.pencacah = setInterval(() => (this.teks = jam()), 1000);
        },
        destroy() {
            clearInterval(this.pencacah);
        },
    };
}

/** Menyesuaikan surat A4 (794 px) dengan lebar wadah, atau mengikuti tombol perbesar/perkecil. */
export function zoomSurat(awal = null) {
    return {
        zoom: awal ?? 1,
        init() {
            if (awal === null) {
                // Wadah tersembunyi (langkah wizard) lebarnya 0, sehingga dipakai lebar kolom mobile.
                const pas = () => (this.zoom = Math.min(1, (this.$el.clientWidth || Math.min(window.innerWidth, 430) - 32) / 794));
                pas();
                window.addEventListener('resize', pas);
            }
        },
        ubah(selisih) {
            this.zoom = Math.min(1.5, Math.max(0.4, Math.round((this.zoom + selisih) * 10) / 10));
        },
    };
}

/** Memaksa pola JJ:MM sambil mengetik, sehingga tidak bergantung format 12 jam milik input time. */
export function formatJam(nilai) {
    const angka = String(nilai).replace(/\D/g, '').slice(0, 4);
    return angka.length > 2 ? `${angka.slice(0, 2)}:${angka.slice(2)}` : angka;
}

export function gunakanLokasiSaya(lat = '', lng = '') {
    return {
        lat,
        lng,
        memuat: false,
        galat: '',
        ambil() {
            this.galat = '';
            if (diblokirBingkai('geolocation')) {
                this.galat = PESAN_BINGKAI;
                return;
            }
            this.memuat = true;
            navigator.geolocation.getCurrentPosition(
                (p) => {
                    this.lat = p.coords.latitude.toFixed(7);
                    this.lng = p.coords.longitude.toFixed(7);
                    this.memuat = false;
                },
                () => {
                    this.galat = 'Lokasi tidak terbaca. Periksa izin lokasi browser.';
                    this.memuat = false;
                },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },
    };
}

export async function kirimQr(url) {
    const respons = await kirim(url);
    const data = await respons.json().catch(() => ({}));
    window.Alpine.store('toast').tampil(respons.ok ? data.pesan : 'Gagal mengirim pemberitahuan.');
}

export function unduhQrPng(elemenSvg, namaBerkas) {
    const svg = new XMLSerializer().serializeToString(elemenSvg);
    const url = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml;charset=utf-8' }));
    const gambar = new Image();
    gambar.onload = () => {
        const kanvas = document.createElement('canvas');
        kanvas.width = kanvas.height = 960;
        const konteks = kanvas.getContext('2d');
        konteks.fillStyle = '#fff';
        konteks.fillRect(0, 0, 960, 960);
        // Tepi putih menjaga zona tenang QR agar dapat dibaca saat gambarnya diunggah kembali.
        konteks.drawImage(gambar, 100, 100, 760, 760);
        URL.revokeObjectURL(url);
        const tautan = document.createElement('a');
        tautan.download = namaBerkas;
        tautan.href = kanvas.toDataURL('image/png');
        tautan.click();
    };
    gambar.src = url;
}
