<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\CalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(
        protected CalendarService $calendarService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $validator = Validator::make(
            $request->query(),
            [
                'q' => 'nullable|string|max:255',

                'date' => [
                    'nullable',
                    'date_format:Y-m-d',
                    'after_or_equal:1900-01-01',
                    'before_or_equal:2100-12-31',
                ],

                'month' => [
                    'nullable',
                    'string',
                    'regex:/^(19\d{2}|20\d{2}|2100)-(0[1-9]|1[0-2])$/D',
                ],

                'event' => 'nullable|integer|min:1',
            ]
        );

        abort_if(
            $validator->fails(),
            422,
            'Parameter kalender tidak valid.'
        );

        $input = $validator->validated();

        if ($request->expectsJson()) {
            return response()->json(
                $this->calendarService->searchPortal(
                    $input['q'] ?? ''
                )
            );
        }

        return view(
            'pages.portal.kalender',
            $this->calendarService->getPortalData($input)
        );
    }
}
