<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportProductsRequest extends FormRequest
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
            // Extension-based: browsers report inconsistent MIME types for csv / sql files.
            'file' => ['required', 'file', 'max:10240', 'extensions:csv,txt,xlsx,sql'],
            'dry_run' => ['nullable', 'boolean'],
        ];
    }
}
