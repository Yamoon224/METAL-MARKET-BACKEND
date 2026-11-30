<?php

namespace App\Modules\Orders\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'issued_on' => $this->issued_on->toDateString(),
            'order' => new OrderResource($this->whenLoaded('order')),
        ];
    }
}
