<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $activeVariants = $this->variants->where('is_active', true);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'option_name' => $this->option_name,
            'image_path' => $this->image_path,
            'images' => $this->images ?? ($this->image_path ? [$this->image_path] : []),
            'is_featured' => $this->is_featured,
            'is_active' => $this->is_active,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'price_from' => $activeVariants->min('price'),
            'has_discount' => $activeVariants->contains(
                fn ($variant) => $variant->compare_at_price && $variant->compare_at_price > $variant->price
            ),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
        ];
    }
}
