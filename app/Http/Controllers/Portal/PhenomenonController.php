<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\PhenomenonService;
use Illuminate\View\View;

class PhenomenonController extends Controller
{
    public function __construct(
        protected PhenomenonService $phenomenonService
    ) {}

    public function index(): View
    {
        return view(
            'pages.portal.fenomena',
            $this->phenomenonService->getPortalData()
        );
    }
}
