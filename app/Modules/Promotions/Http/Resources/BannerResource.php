<?php

namespace App\Modules\Promotions\Http\Resources;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Banner */
class BannerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'discount_label' => $this->discount_label,
            'image_path' => $this->image_path,
            'cta_label' => $this->cta_label,
            'cta_link' => $this->cta_link,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
