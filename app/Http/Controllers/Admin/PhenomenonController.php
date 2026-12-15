<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PhenomenonRequest;
use App\Models\Phenomenon;
use App\Services\Excel\PhenomenonExcel;
use App\Services\PhenomenonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhenomenonController extends Controller
{
    public function __construct(
        protected PhenomenonService $phenomenonService,
        protected PhenomenonExcel $phenomenonExcel
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',

            'year' => 'nullable|integer|between:1900,2100',

            'region' => [
                'nullable',
                'integer',
                Rule::exists('stat_regions', 'id'),
            ],

            'category' => [
                'nullable',
                'string',
                Rule::in(PhenomenonService::categories()),
            ],

            'month' => 'nullable|integer|between:1,12',
        ]);

        return view(
            'pages.admin.phenomena.index',
            $this->phenomenonService->getIndexData($filters)
        );
    }

    public function create(Request $request): View
    {
        $data = $this->phenomenonService->getFormData();

        $data['hasPreview'] = $this->phenomenonService->activePreview(
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        ) !== null;

        return view(
            'pages.admin.phenomena.form',
            $data
        );
    }

    public function store(
        PhenomenonRequest $request
    ): RedirectResponse {
        $this->phenomenonService->create(
            $request->validated()
        );

        return $this->indexNotice(
            'Fenomena berhasil disimpan.'
        );
    }

    public function show(Phenomenon $phenomenon): View
    {
        return view(
            'pages.admin.phenomena.form',
            $this->phenomenonService->getFormData($phenomenon)
        );
    }

    public function update(
        PhenomenonRequest $request,
        Phenomenon $phenomenon
    ): RedirectResponse {
        $this->phenomenonService->update(
            $phenomenon,
            $request->validated()
        );

        return redirect()
            ->route('admin.phenomena.show', $phenomenon)
            ->with(
                'phenomenon_notice',
                'Fenomena berhasil diperbarui.'
            );
    }

    public function destroy(
        Phenomenon $phenomenon
    ): RedirectResponse {
        $phenomenon->delete();

        return $this->indexNotice(
            'Fenomena berhasil dihapus.'
        );
    }

    public function template(): StreamedResponse
    {
        return $this->phenomenonExcel->template();
    }

    public function previewImport(
        Request $request
    ): RedirectResponse {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:4096',
        ]);

        $rows = $this->phenomenonExcel->preview(
            $request->file('file')->getPathname()
        );

        $this->phenomenonService->rememberPreview(
            $request->session(),
            $rows,
            (string) $request->user()->getAuthIdentifier()
        );

        return redirect()
            ->route('admin.phenomena.import.show')
            ->with(
                'phenomenon_notice',
                'File Excel berhasil dianalisis.'
            );
    }

    public function showImportPreview(
        Request $request
    ): View|RedirectResponse {
        $preview = $this->phenomenonService->activePreview(
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        );

        if (! $preview) {
            return redirect()
                ->route('admin.phenomena.create', [
                    'mode' => 'excel',
                ])
                ->withErrors([
                    'import' => 'Preview tidak tersedia atau telah kedaluwarsa.',
                ]);
        }

        $regionNames = collect(
            PhenomenonService::regions()
        )->pluck('name', 'id')->all();

        return view(
            'pages.admin.phenomena.import-preview',
            compact('preview', 'regionNames')
        );
    }

    public function commitImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
            'confirm' => 'accepted',
        ], [
            'confirm.accepted' => 'Setujui hasil preview sebelum menyimpan fenomena.',
        ]);

        [$created, $skipped] =
            $this->phenomenonService->commitImport(
                $request->session(),
                (string) $request->user()->getAuthIdentifier(),
                $validated['token']
            );

        return $this->indexNotice(
            "Import selesai. {$created} fenomena disimpan, {$skipped} data duplikat dilewati."
        );
    }

    public function cancelImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
        ]);

        $this->phenomenonService->cancelImport(
            $request->session(),
            (string) $request->user()->getAuthIdentifier(),
            $validated['token']
        );

        return redirect()
            ->route('admin.phenomena.create', [
                'mode' => 'excel',
            ])
            ->with(
                'phenomenon_notice',
                'Import fenomena dibatalkan.'
            );
    }

    private function indexNotice(
        string $message
    ): RedirectResponse {
        return redirect()
            ->route('admin.phenomena.index')
            ->with('phenomenon_notice', $message);
    }
}
