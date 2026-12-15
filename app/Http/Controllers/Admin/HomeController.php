<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeSettingRequest;
use App\Services\HomeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected HomeService $homeService
    ) {}

    public function index(): View
    {
        return view(
            'pages.admin.home.index',
            $this->homeService->getAdminData()
        );
    }

    public function update(
        HomeSettingRequest $request
    ): RedirectResponse {
        $this->homeService->update(
            $request->validated()
        );

        return redirect()
            ->route('admin.home.index')
            ->with(
                'home_notice',
                'Pengaturan beranda berhasil disimpan.'
            );
    }
}
