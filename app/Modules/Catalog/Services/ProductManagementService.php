<?php

namespace App\Modules\Catalog\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductManagementService
{
    public function paginate(): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category', 'variants'])
            ->latest()
            ->paginate(20);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        $variants = $data['variants'] ?? [];
        unset($data['variants']);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name']);

        return $this->persist(new Product, $data, $variants);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $variants = $data['variants'] ?? null;
        unset($data['variants']);

        if (array_key_exists('slug', $data) && $data['slug']) {
            $data['slug'] = $this->uniqueSlug($data['slug'], $product->id);
        }

        return $this->persist($product, $data, $variants);
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>|null  $variants
     */
    private function persist(Product $product, array $data, ?array $variants): Product
    {
        try {
            $product->fill($data)->save();

            if ($variants !== null) {
                $this->syncVariants($product, $variants);
            }
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'product_variants') && str_contains($exception->getMessage(), 'sku')) {
                throw ValidationException::withMessages([
                    'variants' => ['Une des références (SKU) existe déjà.'],
                ]);
            }

            throw $exception;
        }

        return $product->load(['category', 'variants']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $keptIds = [];

        foreach ($variants as $variantData) {
            $variantId = $variantData['id'] ?? null;
            unset($variantData['id']);

            if ($variantId) {
                $variant = $product->variants()->findOrFail($variantId);
                $variant->update($variantData);
            } else {
                $variant = $product->variants()->create($variantData);
            }

            $keptIds[] = $variant->id;
        }

        $product->variants()
            ->whereNotIn('id', $keptIds)
            ->get()
            ->each(fn (ProductVariant $variant) => $variant->delete());
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        $slug = $base;
        $suffix = 2;

        while (
            Product::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
