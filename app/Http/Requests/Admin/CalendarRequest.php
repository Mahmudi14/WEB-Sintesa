<?php

namespace App\Http\Requests\Admin;

use App\Services\CalendarService;
use Illuminate\Foundation\Http\FormRequest;

class CalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return CalendarService::eventRules();
    }

    public function attributes(): array
    {
        return CalendarService::attributes();
    }
}
