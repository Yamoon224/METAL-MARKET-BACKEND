<?php

namespace App\Modules\Quotes\Http\Resources;

use App\Models\QuoteRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QuoteRequest */
class QuoteRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'project_description' => $this->project_description,
            'desired_items' => $this->desired_items,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
