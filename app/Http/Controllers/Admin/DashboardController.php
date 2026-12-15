<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardRequest;
use App\Models\DashboardDataset;
use App\Services\Admin\DashboardService;
use App\Services\Excel\DashboardExcel;
use App\Services\ImportPreviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService,
        protected DashboardExcel $dashboardExcel,
        protected ImportPreviewService $importPreviewService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',

            'category' => [
                'nullable',
                Rule::in(config('sintesa_indicators.categories', [])),
            ],

            'status' => [
                'nullable',
                Rule::in(['draft', 'published', 'archived']),
            ],
        ]);

        return view(
            'pages.admin.dashboard.index',
            $this->dashboardService->getIndexData($filters)
        );
    }

    public function create(): View
    {
        return view(
            'pages.admin.dashboard.create',
            $this->dashboardService->options()
        );
    }

    public function store(DashboardRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        $dataset = $this->dashboardService->create(
            $request->metadata(),
            $file?->getPathname(),
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        );

        $route = $file
            ? 'admin.dashboard.import.show'
            : 'admin.dashboard.show';

        $message = $file
            ? 'Dataset berhasil dibuat. Periksa preview sebelum menyimpan data.'
            : 'Dataset berhasil dibuat sebagai draft. Data Excel dapat ditambahkan kemudian.';

        return redirect()
            ->route($route, $dataset)
            ->with('dashboard_notice', $message);
    }

    public function show(
        Request $request,
        DashboardDataset $dataset
    ): View {
        $tab = $request->query('tab', 'data');

        if (! in_array($tab, ['data', 'metadata', 'preview'], true)) {
            $tab = 'data';
        }

        $input = $tab === 'data'
            ? $request->validate([
                'year' => 'nullable|integer|between:1900,2100',
                'period' => 'nullable|integer|min:1',
            ])
            : $request->query();

        return view(
            'pages.admin.dashboard.show',
            $this->dashboardService->getShowData(
                $dataset,
                $tab,
                $input
            )
        );
    }

    public function update(
        DashboardRequest $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $this->dashboardService->update(
            $dataset,
            $request->metadata(),
            (int) $request->validated('revision')
        );

        return $this->detail(
            $dataset,
            'Metadata berhasil diperbarui.',
            'metadata'
        );
    }

    public function createTemplate(): StreamedResponse
    {
        return $this->dashboardExcel->template();
    }

    public function template(
        DashboardDataset $dataset
    ): StreamedResponse {
        return $this->dashboardExcel->template($dataset);
    }

    public function previewImport(
        Request $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $request->validate([
            'file' => DashboardRequest::fileRules(),
        ]);

        $this->dashboardService->previewImport(
            $request->session(),
            $dataset,
            $request->file('file')->getPathname(),
            (string) $request->user()->getAuthIdentifier()
        );

        return redirect()
            ->route('admin.dashboard.import.show', $dataset)
            ->with(
                'dashboard_notice',
                'File Excel berhasil dianalisis.'
            );
    }

    public function showImportPreview(
        Request $request,
        DashboardDataset $dataset
    ): View|RedirectResponse {
        $preview = $this->importPreviewService->active(
            $request->session(),
            $dataset,
            (string) $request->user()->getAuthIdentifier()
        );

        if (! $preview) {
            return redirect()
                ->route('admin.dashboard.show', $dataset)
                ->withErrors([
                    'import' => 'Preview tidak tersedia atau telah kedaluwarsa.',
                ]);
        }

        return view(
            'pages.admin.dashboard.import-preview',
            compact('dataset', 'preview')
        );
    }

    public function commitImport(
        Request $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
            'confirm' => 'accepted',
        ], [
            'confirm.accepted' => 'Setujui hasil preview sebelum menyimpan dataset.',
        ]);

        $this->dashboardService->commitImport(
            $request->session(),
            $dataset,
            (string) $request->user()->getAuthIdentifier(),
            $validated['token']
        );

        return $this->detail(
            $dataset,
            'Dataset berhasil disimpan.'
        );
    }

    public function cancelImport(
        Request $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
        ]);

        $this->importPreviewService->cancel(
            $request->session(),
            $dataset,
            $validated['token']
        );

        return $this->detail(
            $dataset,
            'Import dataset dibatalkan.'
        );
    }

    public function publish(
        Request $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $validated = $request->validate([
            'revision' => 'required|integer|min:0',
        ]);

        $this->dashboardService->publish(
            $dataset,
            (int) $validated['revision']
        );

        $this->importPreviewService->clear(
            $request->session(),
            $dataset
        );

        return $this->detail(
            $dataset,
            'Dataset berhasil dipublikasikan.',
            'metadata'
        );
    }

    public function archive(
        Request $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $validated = $request->validate([
            'archived' => 'required|boolean',
            'revision' => 'required|integer|min:0',
        ]);

        $archived = (bool) $validated['archived'];

        $this->dashboardService->archive(
            $dataset,
            $archived,
            (int) $validated['revision']
        );

        $this->importPreviewService->clear(
            $request->session(),
            $dataset
        );

        return $this->detail(
            $dataset,
            $archived
                ? 'Dataset berhasil diarsipkan.'
                : 'Dataset berhasil diaktifkan kembali.',
            'metadata'
        );
    }

    public function destroy(
        Request $request,
        DashboardDataset $dataset
    ): RedirectResponse {
        $validated = $request->validate([
            'revision' => 'required|integer|min:0',
        ]);

        $this->dashboardService->delete(
            $dataset,
            (int) $validated['revision']
        );

        $this->importPreviewService->clear(
            $request->session(),
            $dataset
        );

        return redirect()
            ->route('admin.dashboard.index')
            ->with('dashboard_notice', 'Dataset berhasil dihapus.');
    }

    private function detail(
        DashboardDataset $dataset,
        string $message,
        string $tab = 'data'
    ): RedirectResponse {
        return redirect()
            ->route('admin.dashboard.show', [
                'dataset' => $dataset,
                'tab' => $tab,
            ])
            ->with('dashboard_notice', $message);
    }
}
