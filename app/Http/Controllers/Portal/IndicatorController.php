<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class IndicatorController extends Controller
{
    public function index(): View
    {
        $data = config('sintesa_indicators');

        $palette = config('sintesa.chart_colors');

        $indicators = collect($data['indicators'])
            ->map(function ($indicator) use ($palette) {

                $indicator['series'] = collect($indicator['series'])
                    ->values()
                    ->map(function ($series, $index) use ($palette) {

                        $series['color'] = $palette[$index % count($palette)];

                        return $series;
                    })
                    ->all();

                return $indicator;
            })
            ->all();

        return view('pages.portal.indikator', [
            'indicators' => $indicators,
            'regions'    => $data['regions'],
            'years'      => $data['years'],
            'latestYear' => max($data['years']),
        ]);
    }
}
