<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\IndicatorController as AdminIndicatorController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Portal\DashboardController as PortalDashboardController;
use App\Http\Controllers\Portal\IndicatorController as PortalIndicatorController;
use App\Http\Controllers\Admin\CalendarController as AdminCalendarController;
use App\Http\Controllers\Portal\CalendarController as PortalCalendarController;
use App\Http\Controllers\Admin\PhenomenonController as AdminPhenomenonController;
use App\Http\Controllers\Portal\PhenomenonController as PortalPhenomenonController;
use App\Http\Controllers\Admin\ResourceController as AdminResourceController;
use App\Http\Controllers\Portal\ResourceController as PortalResourceController;
use App\Http\Controllers\Admin\HomeController as AdminHomeController;
use App\Http\Controllers\Portal\HomeController as PortalHomeController;
use App\Http\Controllers\Admin\SummaryController as AdminSummaryController;
use Illuminate\Support\Facades\Route;

// Portal
Route::get('/', [PortalHomeController::class, 'index'])
    ->name('beranda');

Route::prefix('indikator')
    ->controller(PortalIndicatorController::class)
    ->group(function () {
        Route::get('/', 'index')->name('indikator');
        Route::get('/{indicator}/data', 'data')->whereNumber('indicator')->name('indikator.data');
        Route::get('/{indicator}/download', 'download')->whereNumber('indicator')->name('indikator.download');
    });

Route::get('/dashboard', [PortalDashboardController::class, 'index'])->name('dashboard');

Route::get('/kalender', [PortalCalendarController::class, 'index'])
    ->name('kalender');
Route::get('/fenomena', [PortalPhenomenonController::class, 'index'])
    ->name('fenomena');
Route::get('/resources', [PortalResourceController::class, 'index'])
    ->name('resources');

// Authentication
Route::controller(LoginController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', 'index')->name('login');
        Route::post('/login', 'authenticate')->middleware('throttle:20,1')->name('login.authenticate');
    });

    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});

// Admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin'])
    ->group(function () {
        Route::get('/', [AdminSummaryController::class, 'index'])
            ->name('dashboard');
        Route::prefix('home')
            ->name('home.')
            ->controller(AdminHomeController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::patch('/', 'update')->name('update');
            });

        Route::prefix('indicators')
            ->name('indicators.')
            ->controller(AdminIndicatorController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/create/template', 'createTemplate')->name('create.template');

                Route::prefix('{indicator}')
                    ->where(['indicator' => '[0-9]+'])
                    ->group(function () {
                        Route::get('/', 'show')->name('show');
                        Route::patch('/', 'update')->name('update');
                        Route::delete('/', 'destroy')->name('destroy');

                        Route::get('/template', 'template')->name('template');

                        Route::prefix('import')
                            ->name('import.')
                            ->group(function () {
                                Route::get('/preview', 'showImportPreview')->name('show');
                                Route::post('/preview', 'previewImport')->name('preview');
                                Route::post('/commit', 'commitImport')->name('commit');
                                Route::post('/cancel', 'cancelImport')->name('cancel');
                            });

                        Route::post('/publish', 'publish')->name('publish');
                        Route::patch('/archive', 'archive')->name('archive');
                    });
            });

        Route::prefix('dashboard')
            ->name('dashboard.')
            ->controller(AdminDashboardController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/create/template', 'createTemplate')->name('create.template');

                Route::prefix('{dataset}')
                    ->where(['dataset' => '[0-9]+'])
                    ->group(function () {
                        Route::get('/', 'show')->name('show');
                        Route::patch('/', 'update')->name('update');
                        Route::delete('/', 'destroy')->name('destroy');

                        Route::get('/template', 'template')->name('template');

                        Route::prefix('import')->name('import.')->group(function () {
                            Route::get('/preview', 'showImportPreview')->name('show');
                            Route::post('/preview', 'previewImport')->name('preview');
                            Route::post('/commit', 'commitImport')->name('commit');
                            Route::post('/cancel', 'cancelImport')->name('cancel');
                        });

                        Route::post('/publish', 'publish')->name('publish');
                        Route::patch('/archive', 'archive')->name('archive');
                    });
            });

        Route::prefix('calendar')
            ->name('calendar.')
            ->controller(AdminCalendarController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/create/template', 'template')
                    ->name('template');

                Route::prefix('import')
                    ->name('import.')
                    ->group(function () {
                        Route::get('/preview', 'showImportPreview')->name('show');
                        Route::post('/preview', 'previewImport')->name('preview');
                        Route::post('/commit', 'commitImport')->name('commit');
                        Route::post('/cancel', 'cancelImport')->name('cancel');
                    });

                Route::prefix('{event}')
                    ->where(['event' => '[0-9]+'])
                    ->group(function () {
                        Route::get('/', 'show')->name('show');
                        Route::patch('/', 'update')->name('update');
                        Route::delete('/', 'destroy')->name('destroy');
                    });
            });


        Route::prefix('phenomena')
            ->name('phenomena.')
            ->controller(AdminPhenomenonController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/create/template', 'template')
                    ->name('template');

                Route::prefix('import')
                    ->name('import.')
                    ->group(function () {
                        Route::get('/preview', 'showImportPreview')->name('show');
                        Route::post('/preview', 'previewImport')->name('preview');
                        Route::post('/commit', 'commitImport')->name('commit');
                        Route::post('/cancel', 'cancelImport')->name('cancel');
                    });

                Route::prefix('{phenomenon}')
                    ->where(['phenomenon' => '[0-9]+'])
                    ->group(function () {
                        Route::get('/', 'show')->name('show');
                        Route::patch('/', 'update')->name('update');
                        Route::delete('/', 'destroy')->name('destroy');
                    });
            });



        Route::prefix('resources')
            ->name('resources.')
            ->controller(AdminResourceController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/create/template', 'template')
                    ->name('template');

                Route::prefix('import')
                    ->name('import.')
                    ->group(function () {
                        Route::get('/preview', 'showImportPreview')
                            ->name('show');

                        Route::post('/preview', 'previewImport')
                            ->name('preview');

                        Route::post('/commit', 'commitImport')
                            ->name('commit');

                        Route::post('/cancel', 'cancelImport')
                            ->name('cancel');
                    });

                Route::prefix('{resource}')
                    ->where(['resource' => '[0-9]+'])
                    ->group(function () {
                        Route::get('/', 'show')->name('show');
                        Route::patch('/', 'update')->name('update');
                        Route::delete('/', 'destroy')->name('destroy');
                    });
            });
    });
