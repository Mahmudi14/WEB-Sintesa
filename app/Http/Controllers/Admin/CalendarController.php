<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CalendarRequest;
use App\Models\CalendarEvent;
use App\Services\CalendarService;
use App\Services\Excel\CalendarExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CalendarController extends Controller
{
    public function __construct(
        protected CalendarService $calendarService,
        protected CalendarExcel $calendarExcel
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'year' => 'nullable|integer|between:1900,2100|required_with:month',
            'month' => 'nullable|integer|between:1,12',
        ]);

        return view(
            'pages.admin.calendar.index',
            $this->calendarService->getIndexData($filters)
        );
    }

    public function create(Request $request): View
    {
        $hasPreview = $this->calendarService->activePreview(
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        ) !== null;

        return view(
            'pages.admin.calendar.form',
            [
                'event' => null,
                'hasPreview' => $hasPreview,
            ]
        );
    }

    public function store(
        CalendarRequest $request
    ): RedirectResponse {
        $this->calendarService->create(
            $request->validated()
        );

        return $this->indexNotice(
            'Agenda berhasil disimpan.'
        );
    }

    public function show(CalendarEvent $event): View
    {
        return view(
            'pages.admin.calendar.form',
            compact('event')
        );
    }

    public function update(
        CalendarRequest $request,
        CalendarEvent $event
    ): RedirectResponse {
        $this->calendarService->update(
            $event,
            $request->validated()
        );

        return redirect()
            ->route('admin.calendar.show', $event)
            ->with(
                'calendar_notice',
                'Agenda berhasil diperbarui.'
            );
    }

    public function destroy(
        CalendarEvent $event
    ): RedirectResponse {
        $event->delete();

        return $this->indexNotice(
            'Agenda berhasil dihapus.'
        );
    }

    public function template(): StreamedResponse
    {
        return $this->calendarExcel->template();
    }

    public function previewImport(
        Request $request
    ): RedirectResponse {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:4096',
        ]);

        $rows = $this->calendarExcel->preview(
            $request->file('file')->getPathname()
        );

        $this->calendarService->rememberPreview(
            $request->session(),
            $rows,
            (string) $request->user()->getAuthIdentifier()
        );

        return redirect()
            ->route('admin.calendar.import.show')
            ->with(
                'calendar_notice',
                'File Excel berhasil dianalisis.'
            );
    }

    public function showImportPreview(
        Request $request
    ): View|RedirectResponse {
        $preview = $this->calendarService->activePreview(
            $request->session(),
            (string) $request->user()->getAuthIdentifier()
        );

        if (! $preview) {
            return redirect()
                ->route('admin.calendar.create', [
                    'mode' => 'excel',
                ])
                ->withErrors([
                    'import' => 'Preview tidak tersedia atau telah kedaluwarsa.',
                ]);
        }

        return view(
            'pages.admin.calendar.import-preview',
            compact('preview')
        );
    }


    public function commitImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
            'confirm' => 'accepted',
            'choices' => 'sometimes|array|max:1000',
            'choices.*' => [
                'required',
                'string',
                'max:40',
                'regex:/^(new|skip|update:[1-9][0-9]*)$/D',
            ],
        ], [
            'confirm.accepted' =>
            'Setujui hasil preview sebelum menyimpan agenda.',
            'choices.*.required' =>
            'Tentukan keputusan untuk setiap agenda yang memerlukan konfirmasi.',
            'choices.*.regex' =>
            'Pilihan penyimpanan agenda tidak valid.',
        ]);

        [
            $created,
            $updated,
            $unchanged,
            $skipped,
        ] = $this->calendarService->commitImport(
            $request->session(),
            (string) $request->user()->getAuthIdentifier(),
            $validated['token'],
            $validated['choices'] ?? []
        );

        return $this->indexNotice(
            "Import selesai. {$created} agenda baru, "
                . "{$updated} diperbarui, "
                . "{$unchanged} tidak berubah, "
                . "dan {$skipped} dilewati."
        );
    }


    public function cancelImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => 'required|string|size:48',
        ]);

        $this->calendarService->cancelImport(
            $request->session(),
            (string) $request->user()->getAuthIdentifier(),
            $validated['token']
        );

        return redirect()
            ->route('admin.calendar.create', [
                'mode' => 'excel',
            ])
            ->with(
                'calendar_notice',
                'Import agenda dibatalkan.'
            );
    }

    private function indexNotice(
        string $message
    ): RedirectResponse {
        return redirect()
            ->route('admin.calendar.index')
            ->with('calendar_notice', $message);
    }
}
