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
        $rules = [
            '_section' => [
                'required',
                'string',
                Rule::in(['featured', 'charts']),
            ],
        ];

        return match ($this->input('_section')) {
            'featured' => [
                ...$rules,
                ...$this->featuredRules(),
            ],

            'charts' => [
                ...$rules,
                ...$this->chartRules(),
            ],

            default => $rules,
        };
    }

    private function featuredRules(): array
    {
        return [
            'featured' => 'present|array|list|max:4',

            'featured.*' =>
            'required|array:series_id,label',

            'featured.*.series_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('indicator_series', 'id'),
            ],

            'featured.*.label' =>
            'nullable|string|max:255',
        ];
    }

    private function chartRules(): array
    {
        return [
            'charts' => 'present|array|list|max:2',

            'charts.*' => [
                'required',
                'array:dataset_id,dimension_key,region_id,label,start_year,end_year',
            ],

            'charts.*.dataset_id' => [
                'required',
                'integer',
                Rule::exists('dashboard_datasets', 'id')
                    ->where('archived', false)
                    ->whereNotNull('published_at'),
            ],

            'charts.*.dimension_key' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{64}$/',
            ],

            'charts.*.region_id' => [
                'required',
                'integer',
                Rule::exists('stat_regions', 'id'),
            ],

            'charts.*.label' =>
            'nullable|string|max:255',

            'charts.*.start_year' => [
                'required',
                'integer',
                'between:1,9999',
            ],

            'charts.*.end_year' => [
                'required',
                'integer',
                'between:1,9999',
                'gte:charts.*.start_year',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            '_section' => 'bagian pengaturan',

            'featured' => 'indikator unggulan',
            'featured.*.series_id' => 'seri indikator',
            'featured.*.label' => 'judul indikator',

            'charts' => 'grafik tren',
            'charts.*.dataset_id' => 'dataset dashboard',
            'charts.*.dimension_key' => 'dimensi statistik',
            'charts.*.region_id' => 'wilayah',
            'charts.*.label' => 'judul grafik',
            'charts.*.start_year' => 'tahun awal',
            'charts.*.end_year' => 'tahun akhir',
        ];
    }

    public function messages(): array
    {
        return [
            'featured.max' =>
            'Maksimal 4 indikator unggulan.',

            'charts.max' =>
            'Maksimal 2 grafik tren.',

            'featured.*.series_id.distinct' =>
            'Seri indikator tidak boleh duplikat.',

            'charts.*.dataset_id.exists' =>
            'Dataset tidak ditemukan atau belum dipublikasikan.',

            'charts.*.start_year.required' =>
            'Tahun awal wajib dipilih.',

            'charts.*.end_year.required' =>
            'Tahun akhir wajib dipilih.',

            'charts.*.end_year.gte' =>
            'Tahun akhir tidak boleh lebih kecil dari tahun awal.',
        ];
    }
}
