<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Enums\StatusQr;
use App\Exceptions\TransisiTidakSah;
use App\Models\Karyawan;
use App\Models\PengajuanDinas;
use App\Models\QrDinas;
use App\Support\Format;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QrDinasService
{
    public const TIDAK_DITEMUKAN = 'tidak_ditemukan';

    public const MILIK_LAIN = 'milik_lain';

    public const LUAR_PERIODE = 'luar_periode';

    public const DICABUT = 'dicabut';

    public function __construct(private NomorPengajuan $nomor, private NotifikasiService $notifikasi) {}

    /**
     * Menerbitkan QR dari dinas luar yang sudah disetujui HR. Hanya penanggung dinas karyawan itu
     * (PIC atasan langsung, atau HR bila yang berangkat adalah PIC) yang boleh menerbitkan.
     *
     * @return array{qr: QrDinas, token: string}
     */
    public function terbitkan(Karyawan $penerbit, PengajuanDinas $dinas): array
    {
        $dinas->loadMissing('karyawan');
        $karyawan = $dinas->karyawan;

        if ($dinas->status !== StatusPengajuan::Disetujui || ! $penerbit->penanggungDinasDari($karyawan)) {
            throw new TransisiTidakSah('QR hanya dapat diterbitkan untuk dinas luar yang sudah disetujui HR, oleh atasan langsung karyawan.');
        }

        if ($dinas->sudahBerakhir()) {
            throw ValidationException::withMessages(['id_dinas' => 'Periode dinas luar ini sudah berakhir.']);
        }

        $token = Str::random(40);

        $qr = DB::transaction(function () use ($penerbit, $dinas, $karyawan, $token) {
            $this->tolakBilaAdaQrAktif($dinas);
            $this->tolakBilaTumpangTindih($karyawan, $dinas);

            return QrDinas::create([
                'kode' => $this->nomor->berikutnya('DL'),
                'id_dinas' => $dinas->getKey(),
                'id_karyawan' => $karyawan->getKey(),
                'id_pembuat' => $penerbit->getKey(),
                'jenis_tujuan' => $dinas->jenis_tujuan,
                'tujuan' => $dinas->tujuan,
                'keperluan' => $dinas->keperluan,
                'berlaku_mulai' => $dinas->tgl_mulai,
                'berlaku_sampai' => $dinas->tgl_selesai,
                'token_hash' => hash('sha256', $token),
                'token_terenkripsi' => Crypt::encryptString($token),
                'status' => 'aktif',
            ]);
        }, 3);

        $this->beritahuKaryawan($qr, $karyawan);

        return ['qr' => $qr, 'token' => $token];
    }

    public function cabut(QrDinas $qr): void
    {
        $qr->update(['status' => 'dicabut', 'dicabut_pada' => now()]);

        $qr->loadMissing('karyawan');
        $this->notifikasi->kirim($qr->karyawan, 'qr_dinas', 'QR dinas luar dicabut',
            'QR '.$qr->kode.' untuk '.$qr->tujuanLengkap().' dicabut. Hubungi atasan bila perlu QR baru.',
            route('m.qr-dinas', [], false), $qr->getKey());
    }

    /** Pemberitahuan tanpa token: QR diunduh karyawan sendiri dari halaman QR Dinas Saya. */
    public function beritahuKaryawan(QrDinas $qr, Karyawan $karyawan): void
    {
        $this->notifikasi->kirim($karyawan, 'qr_dinas', 'QR dinas luar tersedia',
            'Tujuan '.$qr->tujuanLengkap().', periode '.Format::rentang($qr->berlaku_mulai, $qr->berlaku_sampai).'. Unduh QR di halaman QR Dinas Saya, lalu unggah saat presensi.',
            route('m.qr-dinas', [], false), $qr->getKey());
    }

    /** @return array{valid: bool, penyebab: ?string, qr: ?QrDinas} */
    public function periksa(string $token, Karyawan $karyawan): array
    {
        $qr = QrDinas::query()->where('token_hash', hash('sha256', $token))->first();

        $penyebab = match (true) {
            ! $qr => self::TIDAK_DITEMUKAN,
            $qr->id_karyawan !== $karyawan->getKey() => self::MILIK_LAIN,
            $qr->statusTurunan() === StatusQr::Dicabut => self::DICABUT,
            $qr->statusTurunan() !== StatusQr::Aktif => self::LUAR_PERIODE,
            default => null,
        };

        return ['valid' => $penyebab === null, 'penyebab' => $penyebab, 'qr' => $penyebab ? null : $qr];
    }

    public function berlakuUntuk(QrDinas $qr, Karyawan $karyawan): bool
    {
        return $qr->id_karyawan === $karyawan->getKey() && $qr->statusTurunan() === StatusQr::Aktif;
    }

    /** Token polos untuk QR yang disimpan terenkripsi; null untuk QR lama atau data rusak. */
    public function tokenUntuk(QrDinas $qr): ?string
    {
        if ($qr->token_terenkripsi === null) {
            return null;
        }

        try {
            return Crypt::decryptString($qr->token_terenkripsi);
        } catch (DecryptException) {
            return null;
        }
    }

    public function svgUntuk(QrDinas $qr): ?string
    {
        $token = $this->tokenUntuk($qr);

        return $token ? $this->svg($token) : null;
    }

    public function svg(string $token): string
    {
        $penulis = new Writer(new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd));

        return $penulis->writeString($token);
    }

    private function tolakBilaAdaQrAktif(PengajuanDinas $dinas): void
    {
        $ada = QrDinas::query()->where('id_dinas', $dinas->getKey())->where('status', 'aktif')->lockForUpdate()->first();

        if ($ada) {
            throw ValidationException::withMessages([
                'id_dinas' => "QR {$ada->kode} untuk dinas luar ini masih aktif. Cabut dulu bila perlu menerbitkan ulang.",
            ]);
        }
    }

    /** BR-05: tidak boleh ada dua QR aktif yang periodenya tumpang tindih untuk karyawan yang sama. */
    private function tolakBilaTumpangTindih(Karyawan $karyawan, PengajuanDinas $dinas): void
    {
        $bentrok = QrDinas::query()
            ->where('id_karyawan', $karyawan->getKey())
            ->where('status', 'aktif')
            ->whereDate('berlaku_mulai', '<=', $dinas->tgl_selesai->toDateString())
            ->whereDate('berlaku_sampai', '>=', $dinas->tgl_mulai->toDateString())
            ->lockForUpdate()->first();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'id_dinas' => "Periode bertumpang tindih dengan QR aktif {$bentrok->kode}.",
            ]);
        }
    }
}
