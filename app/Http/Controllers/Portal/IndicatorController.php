<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Services\Portal\IndicatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IndicatorController extends Controller
{
    public function __construct(
        protected IndicatorService $indicatorService
    ) {}

    public function index(): View
    {
        return view(
            'pages.portal.indikator',
            $this->indicatorService->getIndexData()
        );
    }

    public function data(
        Request $request,
        Indicator $indicator
    ): View {
        return view(
            'pages.portal.indikator-data',
            $this->indicatorService->getData(
                $indicator,
                $request->query('year')
            )
        );
    }

    public function download(
        Request $request,
        Indicator $indicator
    ): StreamedResponse {
        return $this->indicatorService->download(
            $indicator,
            $request->query('year')
        );
    }
}
