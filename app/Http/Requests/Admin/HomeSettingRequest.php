<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HomeSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'show_featured' => 'required|boolean',
            'show_chart' => 'required|boolean',
            'show_modules' => 'required|boolean',
            'show_calendar' => 'required|boolean',
            'show_phenomena' => 'required|boolean',
            'show_resources' => 'required|boolean',

            'chart_years' => [
                'required',
                'integer',
                Rule::in([0, 5, 10]),
            ],

            'featured' => 'sometimes|array|list|max:4',
            'featured.*' => 'required|array:series_id,label',

            'featured.*.series_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('indicator_series', 'id'),
            ],

            'featured.*.label' => 'nullable|string|max:255',

            'charts' => 'sometimes|array|list|max:12',
            'charts.*' => 'required|array:series_id,label',

            'charts.*.series_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('indicator_series', 'id'),
            ],

            'charts.*.label' => 'nullable|string|max:255',

            'default_series_id' => [
                'nullable',
                'integer',
                Rule::exists('indicator_series', 'id'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'chart_years' => 'rentang tahun grafik',
            'featured' => 'indikator unggulan',
            'featured.*.series_id' => 'seri indikator unggulan',
            'featured.*.label' => 'judul indikator unggulan',
            'charts' => 'grafik tren',
            'charts.*.series_id' => 'seri grafik tren',
            'charts.*.label' => 'judul grafik tren',
            'default_series_id' => 'grafik default',
        ];
    }
}
