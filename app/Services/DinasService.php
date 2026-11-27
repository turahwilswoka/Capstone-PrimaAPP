<?php

namespace App\Services;

use App\Enums\AksiKeputusan;
use App\Enums\StatusPengajuan;
use App\Exceptions\TransisiTidakSah;
use App\Models\Karyawan;
use App\Models\PengajuanDinas;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pengajuan dinas luar: PIC untuk anggota timnya, HR untuk PIC. Disetujui HR sebelum QR boleh diterbitkan. */
class DinasService
{
    /** Status yang masih "hidup": dinas luar lain pada periode yang sama tidak boleh ditumpuk di atasnya. */
    private const MASIH_BERJALAN = ['draf', 'menunggu_hr', 'disetujui', 'dikembalikan'];

    public function __construct(private NomorPengajuan $nomor, private AlurPersetujuan $alur) {}

    /**
     * Membuat pengajuan baru, atau merevisi yang dikembalikan, lalu mengirimnya ke HR.
     * Bila pengajunya HR (untuk PIC), pengajuan langsung disetujui karena HR sendiri pemutusnya.
     */
    public function ajukan(Karyawan $pengaju, array $data, ?PengajuanDinas $dinas = null): PengajuanDinas
    {
        $karyawan = Karyawan::query()->findOrFail($data['id_karyawan']);

        if (! $pengaju->penanggungDinasDari($karyawan)) {
            throw new TransisiTidakSah('Anda tidak berwenang mengajukan dinas luar untuk karyawan ini.');
        }

        if ($dinas && ($dinas->idPemilik() !== $pengaju->getKey() || ! $dinas->status->dapatDiubahPemilik())) {
            throw new TransisiTidakSah;
        }

        $dinas = DB::transaction(function () use ($pengaju, $data, $dinas) {
            $this->tolakBilaBentrok($data, $dinas);

            $dinas ??= new PengajuanDinas([
                'no_pengajuan' => $this->nomor->berikutnya('DNS'),
                'id_pengaju' => $pengaju->getKey(),
                'status' => StatusPengajuan::Draf,
            ]);
            $dinas->fill($data)->save();

            return $dinas;
        }, 3);

        $this->alur->kirim($dinas, $pengaju);

        if ($pengaju->isHr()) {
            $this->alur->putuskan($dinas, $pengaju, AksiKeputusan::Setujui, 'Diajukan langsung oleh HR untuk PIC.');
        }

        return $dinas->refresh();
    }

    private function tolakBilaBentrok(array $data, ?PengajuanDinas $abaikan): void
    {
        $bentrok = PengajuanDinas::query()
            ->where('id_karyawan', $data['id_karyawan'])
            ->whereIn('status', self::MASIH_BERJALAN)
            ->when($abaikan, fn ($q) => $q->whereKeyNot($abaikan->getKey()))
            ->whereDate('tgl_mulai', '<=', $data['tgl_selesai'])
            ->whereDate('tgl_selesai', '>=', $data['tgl_mulai'])
            ->lockForUpdate()->first();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'tgl_mulai' => "Periode bertumpang tindih dengan dinas luar {$bentrok->no_pengajuan} untuk karyawan ini.",
            ]);
        }
    }
}
