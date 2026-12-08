<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A blank SKU is not an error: the service generates one. Dropping the key keeps `distinct` from flagging several blanks.
     */
    protected function prepareForValidation(): void
    {
        $variants = $this->input('variants');

        if (! is_array($variants)) {
            return;
        }

        $this->merge([
            'variants' => array_map(function ($variant) {
                if (is_array($variant) && trim((string) ($variant['sku'] ?? '')) === '') {
                    unset($variant['sku']);
                }

                return $variant;
            }, $variants),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],
            'description' => ['nullable', 'string'],
            'option_name' => ['nullable', 'string', 'max:100'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            // Ordered gallery; the first image becomes the cover (`image_path`).
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['nullable', 'string', 'max:2048'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['nullable', 'array'],
            'variants.*.label' => ['required', 'string', 'max:255'],
            'variants.*.sku' => ['nullable', 'string', 'max:255', 'distinct', 'unique:product_variants,sku'],
            'variants.*.unit' => ['required', 'string', 'max:50'],
            'variants.*.price' => ['required', 'integer', 'min:1000'],
            'variants.*.compare_at_price' => ['nullable', 'integer', 'min:1000'],
            'variants.*.stock_quantity' => ['nullable', 'integer', 'min:0'],
            'variants.*.is_active' => ['nullable', 'boolean'],
        ];
    }
}
