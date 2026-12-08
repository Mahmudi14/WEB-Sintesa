<?php

use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\IndicatorController as PortalIndicatorController;
use App\Http\Controllers\Admin\IndicatorController as AdminIndicatorController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PORTAL ROUTES
|--------------------------------------------------------------------------
*/

Route::view('/', 'pages.portal.beranda')
    ->name('beranda');

Route::get('/indikator', [PortalIndicatorController::class, 'index'])
    ->name('indikator');

Route::get(
    '/indikator/{indicator}/data',
    [PortalIndicatorController::class, 'data']
)
    ->whereNumber('indicator')
    ->name('indikator.data');

Route::get(
    '/indikator/{indicator}/download',
    [PortalIndicatorController::class, 'download']
)
    ->whereNumber('indicator')
    ->name('indikator.download');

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


/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| ADMINISTRATION
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin'])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Admin Dashboard
        |--------------------------------------------------------------------------
        */

        Route::view('/', 'pages.admin.dashboard')
            ->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | Indikator Strategis
        |--------------------------------------------------------------------------
        */

        Route::prefix('indicators')
            ->name('indicators.')
            ->controller(AdminIndicatorController::class)
            ->group(function () {

                // =====================================
                // CRUD INDIKATOR
                // =====================================

                Route::get('/', 'index')
                    ->name('index');

                Route::get('/create', 'create')
                    ->name('create');

                Route::post('/', 'store')
                    ->name('store');

                Route::get('/{indicator}', 'show')
                    ->whereNumber('indicator')
                    ->name('show');

                Route::patch('/{indicator}', 'update')
                    ->whereNumber('indicator')
                    ->name('update');

                Route::delete('/{indicator}', 'destroy')
                    ->whereNumber('indicator')
                    ->name('destroy');


                // =====================================
                // NILAI STATISTIK
                // =====================================

                Route::patch('/{indicator}/values', 'saveValues')
                    ->whereNumber('indicator')
                    ->name('values');


                // =====================================
                // TEMPLATE DAN EXPORT EXCEL
                // =====================================

                // Template untuk indikator baru
                Route::get('/create/template', 'createTemplate')
                    ->name('create.template');

                // Template untuk indikator yang sudah dibuat
                Route::get('/{indicator}/template', 'template')
                    ->whereNumber('indicator')
                    ->name('template');

                // Export data indikator
                Route::get('/{indicator}/export', 'export')
                    ->whereNumber('indicator')
                    ->name('export');


                // =====================================
                // IMPORT EXCEL
                // =====================================

                Route::post('/{indicator}/import/preview', 'previewImport')
                    ->whereNumber('indicator')
                    ->name('import.preview');

                Route::post('/{indicator}/import/commit', 'commitImport')
                    ->whereNumber('indicator')
                    ->name('import.commit');

                Route::post('/{indicator}/import/cancel', 'cancelImport')
                    ->whereNumber('indicator')
                    ->name('import.cancel');


                // =====================================
                // PUBLIKASI DAN ARSIP
                // =====================================

                Route::post('/{indicator}/publish', 'publish')
                    ->whereNumber('indicator')
                    ->name('publish');

                Route::patch('/{indicator}/archive', 'archive')
                    ->whereNumber('indicator')
                    ->name('archive');
            });

        // Dashboard Statistik
        // Dashboard Statistik
        Route::prefix('statistics')
            ->name('statistics.')
            ->controller(StatisticsController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/create/template', 'createTemplate')->name('create.template');
                Route::get('/{dataset}', 'show')->whereNumber('dataset')->name('show');
                Route::get('/{dataset}/template', 'template')->whereNumber('dataset')->name('template');

                Route::post('/{dataset}/import/preview', 'previewImport')->whereNumber('dataset')->name('import.preview');
                Route::post('/{dataset}/import/commit', 'commitImport')->whereNumber('dataset')->name('import.commit');
                Route::post('/{dataset}/import/cancel', 'cancelImport')->whereNumber('dataset')->name('import.cancel');
                Route::get('/{dataset}/import/preview', 'showImportPreview')
                    ->whereNumber('dataset')->name('import.show');
                Route::patch('/{dataset}', 'update')
                    ->whereNumber('dataset')->name('update');
                Route::patch('/{dataset}/archive', 'archive')->whereNumber('dataset')->name('archive');
                Route::delete('/{dataset}', 'destroy')->whereNumber('dataset')->name('destroy');
            });
    });
