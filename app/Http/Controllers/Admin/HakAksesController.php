<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\HakAkses;
use Illuminate\View\View;

class HakAksesController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.hak-akses', ['matriks' => HakAkses::matriks()]);
    }
}
