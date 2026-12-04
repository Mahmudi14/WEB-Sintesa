<?php

use Illuminate\Support\Facades\Route;

// Include DI DALAM group admin yang sudah dilindungi auth dan can:access-admin.
Route::prefix('indicators')->name('indicators.')->group(function () {
    Route::get('/', function () {
        return view('pages.admin.indicators.index', [
            'tables' => config('sintesa_indicator_preview.tables'),
            'categories' => config('sintesa_indicator_preview.categories'),
        ]);
    })->name('index');

    Route::get('/create', function () {
        return view('pages.admin.indicators.create', [
            'categories' => config('sintesa_indicator_preview.categories'),
            'units' => config('sintesa_indicator_preview.units'),
        ]);
    })->name('create');

    Route::get('/{id}', function (string $id) {
        $indicator = collect(config('sintesa_indicator_preview.tables'))->firstWhere('id', $id);
        abort_unless($indicator, 404);
        $periods = [];
        foreach ([2025, 2024, 2023] as $year) {
            $periods[(string) $year] = array_map(
                fn ($row) => array_map(fn ($value) => round($value - (2025 - $year) * .1, 2), $row),
                $indicator['base']
            );
        }
        return view('pages.admin.indicators.show', [
            'indicator' => $indicator,
            'regions' => config('sintesa_indicator_preview.regions'),
            'periods' => $periods,
            'palette' => config('sintesa.chart_colors', config('sintesa_indicator_preview.palette')),
            'categories' => config('sintesa_indicator_preview.categories'),
            'units' => config('sintesa_indicator_preview.units'),
        ]);
    })->name('show');
});
