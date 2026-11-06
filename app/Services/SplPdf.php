<?php

namespace App\Services;

use App\Models\PengajuanLembur;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

class SplPdf
{
    public function buat(PengajuanLembur $lembur): DomPdf
    {
        return Pdf::loadView('spl.pdf', ['lembur' => $lembur])->setPaper('a4');
    }

    public function namaBerkas(PengajuanLembur $lembur): string
    {
        return 'SPL-'.$lembur->no_pengajuan.'.pdf';
    }
}
