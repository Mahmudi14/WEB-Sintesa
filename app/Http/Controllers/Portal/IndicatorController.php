<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class IndicatorController extends Controller
{
    public function index(): View
    {
        $data = config('sintesa_indicators');

        return view('pages.portal.indikator', [
            'indicators' => $data['indicators'],
            'regions' => $data['regions'],
            'years' => $data['years'],
            'latestYear' => max($data['years']),
        ]);
    }
}
