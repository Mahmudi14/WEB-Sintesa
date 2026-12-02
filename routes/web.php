<?php

use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\IndicatorController;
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
