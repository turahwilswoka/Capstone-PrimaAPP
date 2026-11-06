<?php

namespace App\Services;

interface FaceVerifier
{
    public function verifikasi(string $fotoBiner): bool;
}
