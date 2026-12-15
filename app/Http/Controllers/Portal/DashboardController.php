<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function index(Request $request): View
    {
        $data = $this->dashboardService->getIndexData(
            $request->query()
        );

        if ($request->query('_fragment') === 'card') {
            abort_unless($data['dataset'], 404);

            return view(
                'pages.portal.dashboard._card',
                $data
            );
        }

        return view(
            'pages.portal.dashboard',
            $data
        );
    }
}
