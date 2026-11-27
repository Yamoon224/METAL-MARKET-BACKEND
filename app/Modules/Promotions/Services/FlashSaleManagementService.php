<?php

namespace App\Modules\Promotions\Services;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FlashSaleManagementService
{
    public function paginate(): LengthAwarePaginator
    {
        return FlashSale::query()
            ->with('items.productVariant.product')
            ->latest()
            ->paginate(20);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): FlashSale
    {
        $items = $data['items'] ?? [];
        unset($data['items']);

        $flashSale = FlashSale::create($data);

        $this->syncItems($flashSale, $items);

        return $flashSale->load('items.productVariant.product');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(FlashSale $flashSale, array $data): FlashSale
    {
        $items = $data['items'] ?? null;
        unset($data['items']);

        $flashSale->update($data);

        if ($items !== null) {
            $this->syncItems($flashSale, $items);
        }

        return $flashSale->load('items.productVariant.product');
    }

    public function delete(FlashSale $flashSale): void
    {
        $flashSale->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(FlashSale $flashSale, array $items): void
    {
        $keptIds = [];

        foreach ($items as $itemData) {
            $itemId = $itemData['id'] ?? null;
            unset($itemData['id']);

            if ($itemId) {
                $item = $flashSale->items()->findOrFail($itemId);
                $item->update($itemData);
            } else {
                $item = $flashSale->items()->create($itemData);
            }

            $keptIds[] = $item->id;
        }

        $flashSale->items()
            ->whereNotIn('id', $keptIds)
            ->get()
            ->each(fn (FlashSaleItem $item) => $item->delete());
    }
}
