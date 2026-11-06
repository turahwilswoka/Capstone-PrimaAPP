<?php

use App\Http\Controllers\Api\RekapApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('kunci.payroll')->group(function () {
    Route::get('rekap', RekapApiController::class);
});
