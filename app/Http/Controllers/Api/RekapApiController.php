<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Rekap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RekapApiController extends Controller
{
    public function __invoke(Request $request, Rekap $rekap): JsonResponse
    {
        $data = $request->validate(['bulan' => ['required', 'date_format:Y-m']]);

        return response()->json(['bulan' => $data['bulan'], 'data' => $rekap->bulan($data['bulan'])]);
    }
}
