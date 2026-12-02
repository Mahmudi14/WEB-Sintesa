<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal Routes
|--------------------------------------------------------------------------
*/

Route::view('/', 'pages.portal.beranda')
    ->name('beranda');

Route::view('/indikator', 'pages.portal.placeholder', [
    'title' => 'Indikator',
])->name('indikator');

Route::view('/dashboard', 'pages.portal.placeholder', [
    'title' => 'Dashboard',
])->name('dashboard');

Route::view('/kalender', 'pages.portal.placeholder', [
    'title' => 'Kalender',
])->name('kalender');

Route::view('/fenomena', 'pages.portal.placeholder', [
    'title' => 'Fenomena',
])->name('fenomena');

Route::view('/resources', 'pages.portal.placeholder', [
    'title' => 'Data & Resources',
])->name('resources');
