<?php

namespace App\Modules\Quotes\Http\Requests;

use App\Models\QuoteRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuoteStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in([
                QuoteRequest::STATUS_NEW,
                QuoteRequest::STATUS_CONTACTED,
                QuoteRequest::STATUS_CLOSED,
            ])],
        ];
    }
}
