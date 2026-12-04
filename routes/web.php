<?php

use App\Http\Controllers\WebJobController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebJobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{id}', [WebJobController::class, 'show'])->name('jobs.show');

Route::get('/health', function () {
    try {
        DB::select('select 1');

        return response()->json([
            'status' => 'ok',
            'database' => 'up',
        ], 200);
    } catch (\Throwable) {
        return response()->json([
            'status' => 'error',
            'database' => 'down',
        ], 503);
    }
});
