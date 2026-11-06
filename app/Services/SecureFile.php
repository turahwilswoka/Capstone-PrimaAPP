<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Swafoto dan bukti hanya tersimpan terenkripsi di disk privat. */
class SecureFile
{
    public function simpanUpload(UploadedFile $berkas, string $folder): string
    {
        return $this->simpanIsi($berkas->get(), $folder);
    }

    public function simpanIsi(string $isi, string $folder): string
    {
        $path = $folder.'/'.Str::uuid().'.enc';
        Storage::disk('local')->put($path, Crypt::encryptString($isi));

        return $path;
    }

    public function baca(string $path): string
    {
        return Crypt::decryptString(Storage::disk('local')->get($path));
    }

    public function hapus(string $path): void
    {
        Storage::disk('local')->delete($path);
    }
}
