<?php

namespace App\Services;

use App\Enums\StatusQr;
use App\Models\Karyawan;
use App\Models\QrDinas;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QrDinasService
{
    public const TIDAK_DITEMUKAN = 'tidak_ditemukan';

    public const MILIK_LAIN = 'milik_lain';

    public const LUAR_PERIODE = 'luar_periode';

    public const DICABUT = 'dicabut';

    public function __construct(private NomorPengajuan $nomor) {}

    /** @return array{qr: QrDinas, token: string} Token polos hanya tersedia di sini, tidak pernah disimpan. */
    public function buat(Karyawan $pic, array $data): array
    {
        $token = Str::random(40);

        $qr = DB::transaction(function () use ($pic, $data, $token) {
            $this->tolakBilaTumpangTindih($data);

            return QrDinas::create([...$data,
                'kode' => $this->nomor->berikutnya('DL'),
                'id_pembuat' => $pic->getKey(),
                'token_hash' => hash('sha256', $token),
                'status' => 'aktif',
            ]);
        }, 3);

        return ['qr' => $qr, 'token' => $token];
    }

    public function cabut(QrDinas $qr): void
    {
        $qr->update(['status' => 'dicabut', 'dicabut_pada' => now()]);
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

    public function svg(string $token): string
    {
        $penulis = new Writer(new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd));

        return $penulis->writeString($token);
    }

    private function tolakBilaTumpangTindih(array $data): void
    {
        $bentrok = QrDinas::query()
            ->where('id_karyawan', $data['id_karyawan'])
            ->where('status', 'aktif')
            ->whereDate('berlaku_mulai', '<=', $data['berlaku_sampai'])
            ->whereDate('berlaku_sampai', '>=', $data['berlaku_mulai'])
            ->lockForUpdate()->first();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'berlaku_mulai' => "Periode bertumpang tindih dengan QR aktif {$bentrok->kode}.",
            ]);
        }
    }
}
