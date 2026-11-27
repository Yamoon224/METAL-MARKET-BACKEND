<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Modules\Reporting\Services\DashboardService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'days' => ['nullable', 'integer', Rule::in(DashboardService::ALLOWED_DAYS)],
        ];
    }
}
