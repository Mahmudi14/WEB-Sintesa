<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\SummaryService;
use Illuminate\View\View;

class SummaryController extends Controller
{
    public function __construct(
        protected SummaryService $summaryService
    ) {}

    public function index(): View
    {
        return view(
            'pages.admin.dashboard',
            $this->summaryService->getData()
        );
    }
}
