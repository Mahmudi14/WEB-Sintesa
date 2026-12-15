<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndicatorRequest;
use App\Models\Indicator;
use App\Services\Admin\IndicatorService;
use App\Services\Excel\IndicatorExcel;
use App\Services\ImportPreviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IndicatorController extends Controller
{
    public function __construct(
        protected IndicatorService $indicatorService,
        protected IndicatorExcel $indicatorExcel,
        protected ImportPreviewService $importPreviewService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',

            'category' => [
                'nullable',
                'string',
                Rule::in(config('sintesa_indicators.categories', [])),
            ],

            'status' => [
                'nullable',
                'string',
                Rule::in(['draft', 'published', 'archived']),
            ],
        ]);

        return view(
            'pages.admin.indicators.index',
            $this->indicatorService->getIndexData($filters)
        );
    }

    public function create(): View
    {
        return view(
            'pages.admin.indicators.create',
            $this->indicatorService->options()
        );
    }

    public function store(IndicatorRequest $request): RedirectResponse
    {
        [$indicator, $preview] = $this->indicatorService->create(
            $request->metadata(),
            $request->file('file')?->getPathname(),
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        );

        $route = $preview
            ? 'admin.indicators.import.show'
            : 'admin.indicators.show';

        $message = $preview
            ? 'Tabel berhasil dibuat. Periksa preview sebelum menyimpan data.'
            : 'Tabel berhasil dibuat sebagai draft. Data Excel dapat ditambahkan kemudian.';

        return redirect()
            ->route($route, $indicator)
            ->with('indicator_notice', $message);
    }

    public function show(
        Request $request,
        Indicator $indicator
    ): View|RedirectResponse {
        $tab = $request->query('tab', 'data');

        if ($tab === 'data') {
            $preview = $this->importPreviewService->active(
                $request->session(),
                $indicator,
                (string) $request->user()->getAuthIdentifier()
            );

            if ($preview) {
                return redirect()
                    ->route('admin.indicators.import.show', $indicator);
            }
        }

        return view(
            'pages.admin.indicators.show',
            $this->indicatorService->getShowData(
                $indicator,
                $request->query('year'),
                $tab
            )
        );
    }

    public function update(
        IndicatorRequest $request,
        Indicator $indicator
    ): RedirectResponse {
        $this->indicatorService->update(
            $indicator,
            $request->metadata(),
            (int) $request->validated('revision')
        );

        $this->importPreviewService->clear(
            $request->session(),
            $indicator
        );

        return $this->detail(
            $indicator,
            'Metadata berhasil disimpan.',
            'metadata'
        );
    }

    public function saveValues(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $validated = $request->validate([
            'year' => 'required|integer|between:1900,2100',
            'revision' => 'required|integer|min:0',
            'cells' => 'required|array|max:7',
            'cells.*' => 'required|array|max:10',
            'cells.*.*' => 'nullable',
        ]);

        $year = (int) $validated['year'];

        $changed = $this->indicatorService->saveValues(
            $indicator,
            $year,
            $validated['cells'],
            (int) $validated['revision']
        );

        if ($changed > 0) {
            $this->importPreviewService->clear(
                $request->session(),
                $indicator
            );
        }

        return $this->detail(
            $indicator,
            $changed > 0
                ? "{$changed} sel berhasil diperbarui."
                : 'Tidak ada perubahan data.',
            'data',
            $year
        );
    }

    public function createTemplate(
        Request $request
    ): StreamedResponse {
        return $this->indicatorExcel->download(
            null,
            $this->year($request),
            true
        );
    }

    public function template(
        Request $request,
        Indicator $indicator
    ): StreamedResponse {
        return $this->indicatorExcel->download(
            $indicator,
            $this->year($request),
            true
        );
    }

    public function export(
        Request $request,
        Indicator $indicator
    ): StreamedResponse {
        return $this->indicatorExcel->download(
            $indicator,
            $this->year($request),
            false
        );
    }

    public function previewImport(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:4096',
        ]);

        $this->indicatorService->previewImport(
            $request->session(),
            $indicator,
            $request->file('file')->getPathname(),
            (string) $request->user()->getAuthIdentifier()
        );

        return redirect()
            ->route('admin.indicators.import.show', $indicator)
            ->with(
                'indicator_notice',
                'File Excel berhasil dianalisis.'
            );
    }

    public function showImportPreview(
        Request $request,
        Indicator $indicator
    ): View|RedirectResponse {
        $preview = $this->importPreviewService->active(
            $request->session(),
            $indicator,
            (string) $request->user()->getAuthIdentifier()
        );

        if (! $preview) {
            return redirect()
                ->route('admin.indicators.show', $indicator)
                ->withErrors([
                    'import' => 'Preview tidak tersedia atau telah kedaluwarsa.',
                ]);
        }

        return view(
            'pages.admin.indicators.import-preview',
            $this->indicatorService->getImportPreviewData(
                $indicator,
                $preview
            )
        );
    }

    public function commitImport(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
            'revision' => 'required|integer|min:0',
        ]);

        $preview = $this->importPreviewService->requirePreview(
            $request->session(),
            $indicator,
            (string) $request->user()->getAuthIdentifier(),
            $validated['token']
        );

        $rules = [];

        if ($preview['new']) {
            $rules['approve_series'] = 'accepted';
        }

        if ($preview['overwrites']) {
            $rules['approve_overwrite'] = 'accepted';
        }

        if (! $rules) {
            $rules['confirm'] = 'accepted';
        }

        $request->validate($rules, [
            'approve_series.accepted' => 'Setujui penambahan seri statistik.',
            'approve_overwrite.accepted' => 'Setujui pembaruan nilai statistik.',
            'confirm.accepted' => 'Setujui hasil preview sebelum menyimpan data.',
        ]);

        $this->indicatorService->commitImport(
            $indicator,
            $preview,
            (int) $validated['revision']
        );

        $this->importPreviewService->clear(
            $request->session(),
            $indicator
        );

        return $this->detail(
            $indicator,
            'Import berhasil. Data statistik telah disimpan.'
        );
    }

    public function cancelImport(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
        ]);

        $this->importPreviewService->cancel(
            $request->session(),
            $indicator,
            $validated['token']
        );

        return $this->detail(
            $indicator,
            'Import data statistik dibatalkan.'
        );
    }

    public function publish(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $this->indicatorService->publish(
            $indicator,
            $this->revision($request)
        );

        $this->importPreviewService->clear(
            $request->session(),
            $indicator
        );

        return $this->detail(
            $indicator,
            'Tabel berhasil dipublikasikan. Seluruh tahun data tersedia pada portal publik.',
            'metadata'
        );
    }

    public function archive(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $validated = $request->validate([
            'archived' => 'required|boolean',
            'revision' => 'required|integer|min:0',
        ]);

        $archived = (bool) $validated['archived'];

        $this->indicatorService->archive(
            $indicator,
            $archived,
            (int) $validated['revision']
        );

        $this->importPreviewService->clear(
            $request->session(),
            $indicator
        );

        return $this->detail(
            $indicator,
            $archived
                ? 'Tabel berhasil diarsipkan.'
                : 'Tabel berhasil diaktifkan kembali.',
            'metadata'
        );
    }

    public function destroy(
        Request $request,
        Indicator $indicator
    ): RedirectResponse {
        $this->indicatorService->delete(
            $indicator,
            $this->revision($request)
        );

        $this->importPreviewService->clear(
            $request->session(),
            $indicator
        );

        return redirect()
            ->route('admin.indicators.index')
            ->with('indicator_notice', 'Tabel berhasil dihapus.');
    }

    private function year(Request $request): int
    {
        return (int) $request->validate([
            'year' => 'required|integer|between:1900,2100',
        ])['year'];
    }

    private function revision(Request $request): int
    {
        return (int) $request->validate([
            'revision' => 'required|integer|min:0',
        ])['revision'];
    }

    private function detail(
        Indicator $indicator,
        string $message,
        string $tab = 'data',
        ?int $year = null
    ): RedirectResponse {
        return redirect()
            ->route('admin.indicators.show', array_filter([
                'indicator' => $indicator->id,
                'tab' => $tab,
                'year' => $year,
            ]))
            ->with('indicator_notice', $message);
    }
}
