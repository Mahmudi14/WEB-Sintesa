<?php

namespace App\Http\Requests\Admin;

use App\Services\ResourceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
                'max:10000',
            ],

            'category' => [
                'required',
                'string',
                Rule::in(array_keys(
                    ResourceService::categories()
                )),
            ],

            'year' => [
                'required',
                'integer',
                'between:1900,2100',
            ],

            'source_name' => [
                'required',
                'string',
                'max:255',
            ],

            'url' => [
                'required',
                'string',
                'url:http,https',
                'max:2048',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul resource',
            'description' => 'deskripsi',
            'category' => 'kategori',
            'year' => 'tahun',
            'source_name' => 'nama sumber',
            'url' => 'URL resource',
        ];
    }
}
