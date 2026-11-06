<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TransisiTidakSah extends AccessDeniedHttpException
{
    public function __construct(string $pesan = 'Tindakan ini tidak sah untuk status pengajuan saat ini.')
    {
        parent::__construct($pesan);
    }
}
