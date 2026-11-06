const JEDA_POLLING_MS = 30000;

function perbaruiLonceng(jumlah) {
    document.querySelectorAll('[data-lonceng-angka]').forEach((el) => {
        el.textContent = jumlah;
        el.classList.toggle('hidden', jumlah < 1);
    });
}

function tampilkanBannerDadakan(notif) {
    const banner = document.querySelector('[data-banner-dadakan]');
    if (!banner) return;
    banner.querySelector('[data-isi]').textContent = `${notif.isi} ${notif.waktu}`;
    banner.querySelector('a').href = notif.tautan;
    banner.classList.remove('hidden');
}

/** Layanan Node bersifat tambahan: polling tetap menjaga lonceng saat koneksi langsung tidak tersedia. */
export function mulaiRealtime() {
    const url = document.querySelector('meta[name="realtime-url"]')?.content;
    const token = document.querySelector('meta[name="realtime-token"]')?.content;
    const ringkasUrl = document.querySelector('meta[name="notifikasi-ringkas"]')?.content;
    if (!ringkasUrl) return;

    let tersambung = false;

    setInterval(async () => {
        if (tersambung || document.hidden) return;
        try {
            const respons = await fetch(ringkasUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (respons.ok) {
                perbaruiLonceng((await respons.json()).belum_dibaca);
            }
        } catch {
            // Jaringan sesaat terputus; dicoba lagi pada putaran berikutnya.
        }
    }, JEDA_POLLING_MS);

    // Lewat tunnel https, alamat http layanan Node akan diblokir browser; cukup memakai polling.
    if (!url || !token || (window.location.protocol === 'https:' && url.startsWith('http:'))) return;

    import('socket.io-client').then(({ io }) => {
        const soket = io(url, { auth: { token }, reconnectionAttempts: 3, reconnectionDelay: JEDA_POLLING_MS, reconnectionDelayMax: JEDA_POLLING_MS });
        soket.on('connect', () => (tersambung = true));
        soket.on('disconnect', () => (tersambung = false));
        soket.on('notif', (notif) => {
            perbaruiLonceng(notif.belum_dibaca);
            window.Alpine.store('toast').tampil(notif.judul);
            if (notif.jenis === 'lembur_dadakan') {
                tampilkanBannerDadakan(notif);
            }
        });
    });
}
