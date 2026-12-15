<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResourceRequest;
use App\Models\DataResource;
use App\Services\Excel\ResourceExcel;
use App\Services\ResourceImportService;
use App\Services\ResourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceController extends Controller
{
    public function __construct(
        protected ResourceService $resourceService,
        protected ResourceExcel $resourceExcel,
        protected ResourceImportService $resourceImportService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',

            'category' => [
                'nullable',
                'string',
                Rule::in(array_keys(
                    ResourceService::categories()
                )),
            ],

            'year' => 'nullable|integer|between:1900,2100',
        ]);

        return view(
            'pages.admin.resources.index',
            $this->resourceService->getIndexData($filters)
        );
    }

    public function create(Request $request): View
    {
        $hasPreview = $this->resourceImportService->activePreview(
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        ) !== null;

        return view(
            'pages.admin.resources.form',
            [
                ...$this->resourceService->getFormData(),
                'hasPreview' => $hasPreview,
            ]
        );
    }

    public function store(
        ResourceRequest $request
    ): RedirectResponse {
        DataResource::create(
            $request->validated()
        );

        return $this->indexNotice(
            'Resource berhasil disimpan.'
        );
    }

    public function show(DataResource $resource): View
    {
        return view(
            'pages.admin.resources.form',
            $this->resourceService->getFormData($resource)
        );
    }

    public function update(
        ResourceRequest $request,
        DataResource $resource
    ): RedirectResponse {
        $resource->update(
            $request->validated()
        );

        return redirect()
            ->route('admin.resources.show', $resource)
            ->with(
                'resource_notice',
                'Resource berhasil diperbarui.'
            );
    }

    public function destroy(
        DataResource $resource
    ): RedirectResponse {
        $resource->delete();

        return $this->indexNotice(
            'Resource berhasil dihapus.'
        );
    }

    public function template(): StreamedResponse
    {
        return $this->resourceExcel->template();
    }

    public function previewImport(
        Request $request
    ): RedirectResponse {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:4096',
        ]);

        $rows = $this->resourceExcel->preview(
            $request->file('file')->getPathname()
        );

        $this->resourceImportService->rememberPreview(
            $request->session(),
            $rows,
            (string) $request->user()->getAuthIdentifier()
        );

        return redirect()
            ->route('admin.resources.import.show')
            ->with(
                'resource_notice',
                'File Excel berhasil dianalisis.'
            );
    }

    public function showImportPreview(
        Request $request
    ): View|RedirectResponse {
        $preview = $this->resourceImportService->activePreview(
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        );

        if (! $preview) {
            return redirect()
                ->route('admin.resources.create', [
                    'mode' => 'excel',
                ])
                ->withErrors([
                    'import' => 'Preview tidak tersedia atau telah kedaluwarsa.',
                ]);
        }

        return view(
            'pages.admin.resources.import-preview',
            compact('preview')
        );
    }

    public function commitImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
            'confirm' => 'accepted',
        ], [
            'confirm.accepted' => 'Setujui hasil preview sebelum menyimpan resource.',
        ]);

        [$created, $skipped] =
            $this->resourceImportService->commitImport(
                $request->session(),
                (string) $request->user()->getAuthIdentifier(),
                $validated['token']
            );

        return $this->indexNotice(
            "Import selesai. {$created} resource disimpan, {$skipped} resource duplikat dilewati."
        );
    }

    public function cancelImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
        ]);

        $this->resourceImportService->cancelImport(
            $request->session(),
            (string) $request->user()->getAuthIdentifier(),
            $validated['token']
        );

        return redirect()
            ->route('admin.resources.create', [
                'mode' => 'excel',
            ])
            ->with(
                'resource_notice',
                'Import resource dibatalkan.'
            );
    }

    private function indexNotice(
        string $message
    ): RedirectResponse {
        return redirect()
            ->route('admin.resources.index')
            ->with('resource_notice', $message);
    }
}
