import { createHmac, timingSafeEqual } from 'node:crypto';
import { createServer } from 'node:http';
import express from 'express';
import { Server } from 'socket.io';

const { PORT = 3001, REALTIME_SECRET, CORS_ORIGIN = 'http://localhost:8000' } = process.env;

if (!REALTIME_SECRET) {
    console.error('REALTIME_SECRET belum diatur di realtime/.env');
    process.exit(1);
}

const samaAman = (a, b) => {
    const bufA = Buffer.from(String(a));
    const bufB = Buffer.from(String(b));
    return bufA.length === bufB.length && timingSafeEqual(bufA, bufB);
};

/** Token buatan Laravel: base64(id.peran.kedaluwarsa).hmacSha256 */
function bacaToken(token) {
    const [isi, tanda] = String(token ?? '').split('.');
    if (!isi || !tanda) return null;

    const seharusnya = createHmac('sha256', REALTIME_SECRET).update(isi).digest('hex');
    if (!samaAman(tanda, seharusnya)) return null;

    const [id, peran, kedaluwarsa] = Buffer.from(isi, 'base64').toString().split('.');
    if (Number(kedaluwarsa) * 1000 < Date.now()) return null;

    return { id, peran };
}

const app = express();
app.use(express.json({ limit: '32kb' }));

const server = createServer(app);
const io = new Server(server, { cors: { origin: CORS_ORIGIN.split(',') } });

io.use((soket, lanjut) => {
    const pengguna = bacaToken(soket.handshake.auth?.token);
    if (!pengguna) return lanjut(new Error('Token tidak valid'));
    soket.data.pengguna = pengguna;
    lanjut();
});

io.on('connection', (soket) => {
    const { id, peran } = soket.data.pengguna;
    soket.join([`user:${id}`, `peran:${peran}`]);
});

app.post('/emit', (req, res) => {
    if (!samaAman(req.get('X-Secret') ?? '', REALTIME_SECRET)) {
        return res.status(401).json({ pesan: 'Rahasia tidak valid' });
    }

    const { room, event, data } = req.body ?? {};
    if (!room || !event) {
        return res.status(422).json({ pesan: 'room dan event wajib' });
    }

    io.to(room).emit(event, data);
    res.json({ ok: true });
});

server.listen(PORT, () => console.log(`Realtime berjalan di port ${PORT}`));
