<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResourceRequest;
use App\Models\DataResource;
use App\Services\ResourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function __construct(
        protected ResourceService $resourceService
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

    public function create(): View
    {
        return view(
            'pages.admin.resources.form',
            $this->resourceService->getFormData()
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

    private function indexNotice(
        string $message
    ): RedirectResponse {
        return redirect()
            ->route('admin.resources.index')
            ->with('resource_notice', $message);
    }
}
