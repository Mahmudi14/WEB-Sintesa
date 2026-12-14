<?php

namespace App\Http\Requests\Admin;

use App\Services\ResourceService;
use Illuminate\Foundation\Http\FormRequest;

class ResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return ResourceService::rules();
    }

    public function attributes(): array
    {
        return ResourceService::attributes();
    }
}
