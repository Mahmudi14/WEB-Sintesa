<?php

namespace App\Http\Requests\Admin;

use App\Models\Indicator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class IndicatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        $indicator = $this->route('indicator');

        $unique = Rule::unique('indicators', 'short');

        if ($indicator instanceof Indicator) {
            $unique->ignore($indicator->id);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'short' => ['bail', 'required', 'string', 'max:30', $unique],
            'category' => 'required|string|max:100',
            'unit' => 'required|string|max:50',
            'source' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',

            'spreadsheet_url' => [
                'bail',
                'nullable',
                'string',
                'url:https',
                'max:2048',
                function ($attribute, $value, $fail) {
                    if (
                        parse_url($value, PHP_URL_USER) !== null ||
                        parse_url($value, PHP_URL_PASS) !== null
                    ) {
                        $fail('Link tidak boleh memuat kredensial.');
                    }
                },
            ],
        ];

        if ($indicator instanceof Indicator) {
            $rules['revision'] = 'required|integer|min:0';
        } else {
            $rules['file'] = 'nullable|file|mimes:xlsx|max:4096';
        }

        return $rules;
    }

    public function metadata(): array
    {
        $indicator = $this->route('indicator');

        return array_merge([
            'description' => null,
            'spreadsheet_url' => null,
            'period' => $indicator?->period ?? 'Tahunan',
        ], Arr::only($this->validated(), [
            'name',
            'short',
            'category',
            'unit',
            'source',
            'description',
            'spreadsheet_url',
        ]));
    }
}
