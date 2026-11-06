<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardData $data): View
    {
        $periode = $request->query('periode') === 'kemarin' ? 'kemarin' : 'hari_ini';

        return view('admin.dashboard', ['periode' => $periode, ...$data->untuk($request->user(), $periode)]);
    }
}
