<?php

namespace App\Http\Requests\Admin;

use App\Models\DashboardDataset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        $dataset = $this->route('dataset');
        $category = $this->input('category');

        $unique = Rule::unique('dashboard_datasets', 'name')
            ->where('category', is_string($category) ? $category : '');

        if ($dataset instanceof DashboardDataset) {
            $unique->ignore($dataset->id);
        }

        $rules = [
            'name' => [
                'bail',
                'required',
                'string',
                'max:255',
                $unique,
            ],
            'category' => [
                'required',
                'string',
                Rule::in(config('sintesa_indicators.categories', [])),
            ],
            'unit' => [
                'required',
                'string',
                Rule::in(config('sintesa_indicators.units', [])),
            ],
        ];

        if ($dataset instanceof DashboardDataset) {
            $rules['revision'] = 'required|integer|min:0';
        } else {
            $rules['file'] = self::fileRules(true);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama dataset sudah tersedia dalam kategori ini.',
        ];
    }

    public function metadata(): array
    {
        return $this->safe()->only([
            'name',
            'category',
            'unit',
        ]);
    }

    public static function fileRules(bool $optional = false): array
    {
        return [
            $optional ? 'nullable' : 'required',
            'file',
            'mimes:xlsx',
            'max:' . config('sintesa_dashboard.import.max_file_kb', 5120),
        ];
    }
}
