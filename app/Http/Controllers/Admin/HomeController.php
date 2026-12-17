<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeSettingRequest;
use App\Services\HomeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected HomeService $homeService
    ) {}

    public function index(
        Request $request
    ): View|JsonResponse {
        if ($request->boolean('preview')) {
            abort_unless(
                $request->user()?->can('access-admin'),
                403
            );

            $data = $request->validate([
                'dataset_id' => [
                    'required',
                    'integer',
                    Rule::exists('dashboard_datasets', 'id')
                        ->where('archived', false)
                        ->whereNotNull('published_at'),
                ],

                'dimension_key' => [
                    'nullable',
                    'string',
                    'regex:/^[a-f0-9]{64}$/',
                ],

                'region_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('stat_regions', 'id'),
                ],

                'start_year' => [
                    'nullable',
                    'integer',
                    'between:1,9999',
                ],

                'end_year' => [
                    'nullable',
                    'integer',
                    'between:1,9999',
                ],

                'label' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
            ]);

            return response()->json(
                $this->homeService->previewDashboard($data)
            );
        }

        return view(
            'pages.admin.home.index',
            $this->homeService->getAdminData()
        );
    }

    public function update(
        HomeSettingRequest $request
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();

        $this->homeService->update($data);

        $message = $data['_section'] === 'featured'
            ? 'Indikator unggulan berhasil disimpan.'
            : 'Grafik tren berhasil disimpan.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'section' => $data['_section'],
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('admin.home.index')
            ->with('home_notice', $message);
    }
}
