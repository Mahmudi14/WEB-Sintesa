<?php

use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\IndicatorController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal Routes
|--------------------------------------------------------------------------
*/

Route::view('/', 'pages.portal.beranda')
    ->name('beranda');

Route::get('/indikator', [IndicatorController::class, 'index'])
    ->name('indikator');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::view('/kalender', 'pages.portal.placeholder', [
    'title' => 'Kalender',
])->name('kalender');

Route::view('/fenomena', 'pages.portal.placeholder', [
    'title' => 'Fenomena',
])->name('fenomena');

Route::view('/resources', 'pages.portal.placeholder', [
    'title' => 'Data & Resources',
])->name('resources');


// =========================================
// AUTHENTICATION
// =========================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'index'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'authenticate'])
        ->middleware('throttle:20,1')
        ->name('login.authenticate');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


// =========================================
// ADMINISTRATION
// =========================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin'])
    ->group(function () {

        Route::view('/', 'pages.admin.dashboard')
            ->name('dashboard');

        require __DIR__ . '/admin-indicators-ui.php';
    });
