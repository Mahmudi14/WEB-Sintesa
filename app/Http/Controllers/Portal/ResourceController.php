<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\ResourceService;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function __construct(
        protected ResourceService $resourceService
    ) {}

    public function index(): View
    {
        return view(
            'pages.portal.resources',
            $this->resourceService->getPortalData()
        );
    }
}
