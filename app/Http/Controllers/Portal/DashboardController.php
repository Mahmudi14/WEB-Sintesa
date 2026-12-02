<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $supportedTypes = [
            'line',
            'bar',
            'horizontal',
            'grouped',
            'stacked',
            'stacked100',
            'donut',
            'pyramid',
        ];

        $charts = collect(
            config('sintesa_dashboard.charts', [])
        )
            ->filter(function ($chart) use ($supportedTypes) {
                return ($chart['enabled'] ?? false) === true
                    && in_array(
                        $chart['type'] ?? '',
                        $supportedTypes,
                        true
                    )
                    && !empty($chart['frames']);
            })
            ->values();

        // Data pengembangan tidak ditampilkan di produksi.
        if (!app()->environment(['local', 'testing'])) {
            $charts = collect();
        }

        return view('pages.portal.dashboard', [
            'charts' => $charts->all(),
        ]);
    }
}
