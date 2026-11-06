<?php

namespace App\Services;

use App\Models\Pengaturan;

/** Simulasi: hasil mengikuti pengaturan face_sim, foto tidak dianalisis. */
class SimulatedFaceVerifier implements FaceVerifier
{
    public function verifikasi(string $fotoBiner): bool
    {
        return match (Pengaturan::nilai('face_sim')) {
            'gagal' => false,
            'acak' => (bool) random_int(0, 1),
            default => true,
        };
    }
}
