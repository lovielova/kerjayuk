<?php

use App\Http\Controllers\WebApplicationController;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\WebJobController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebJobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{id}', [WebJobController::class, 'show'])->name('jobs.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
    Route::post('/jobs/{id}/apply', [WebApplicationController::class, 'apply'])->name('jobs.apply');
    Route::get('/my-applications', [WebApplicationController::class, 'myApplications'])->name('applications.my');
    Route::get('/applications/{id}/cv', [WebApplicationController::class, 'downloadCv'])->name('applications.cv');
});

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
