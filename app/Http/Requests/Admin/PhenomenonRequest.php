<?php

namespace App\Http\Requests\Admin;

use App\Services\PhenomenonService;
use Illuminate\Foundation\Http\FormRequest;

class PhenomenonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return PhenomenonService::rules();
    }

    public function attributes(): array
    {
        return PhenomenonService::attributes();
    }
}
