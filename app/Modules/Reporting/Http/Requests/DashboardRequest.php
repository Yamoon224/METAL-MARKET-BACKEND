<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Modules\Reporting\Services\DashboardService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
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
            // Custom range: both ends or none; `from` and `to` are inclusive.
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if ($validator->errors()->hasAny(['from', 'to']) || ! $this->filled('from')) {
                    return;
                }

                $span = Carbon::parse($this->input('from'))->diffInDays(Carbon::parse($this->input('to'))) + 1;

                if ($span > DashboardService::MAX_RANGE_DAYS) {
                    $validator->errors()->add('to', 'La période ne peut pas dépasser '.DashboardService::MAX_RANGE_DAYS.' jours.');
                }
            },
        ];
    }
}
