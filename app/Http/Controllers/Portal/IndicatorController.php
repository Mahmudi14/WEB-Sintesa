<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\IndicatorData;
use Illuminate\View\View;

class IndicatorController extends Controller
{
    public function index(IndicatorData $indicatorData): View
    {
        return view(
            'pages.portal.indikator',
            $indicatorData->publicPayload()
        );
    }
}
