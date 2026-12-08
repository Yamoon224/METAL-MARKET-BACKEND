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
    public const DEFAULT_PER_PAGE = 20;

    /** Page sizes the admin list may ask for (4 x 3 grid = 12). */
    public const PER_PAGE_OPTIONS = [12, 20, 24, 48];

    public function paginate(int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category', 'variants'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        $variants = $data['variants'] ?? [];
        unset($data['variants']);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name']);

        return $this->persist(new Product, $this->withGallery($data), $variants);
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
        } else {
            unset($data['slug']);
        }

        return $this->persist($product, $this->withGallery($data), $variants);
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    /**
     * Keeps `images` (ordered gallery) and `image_path` (cover) consistent: the cover is always the first image.
     * A client that only sends `image_path` (legacy) gets a one-image gallery.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withGallery(array $data): array
    {
        if (array_key_exists('images', $data)) {
            $images = array_values(array_unique(array_filter(array_map(fn ($url) => trim((string) $url), $data['images'] ?? []), fn ($url) => $url !== '')));

            $data['images'] = $images;
            $data['image_path'] = $images[0] ?? null;
        } elseif (array_key_exists('image_path', $data)) {
            $data['images'] = $data['image_path'] ? [$data['image_path']] : [];
        }

        return $data;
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

            if (blank($variantData['sku'] ?? null)) {
                unset($variantData['sku']);

                if (! $variantId) {
                    $variantData['sku'] = $this->generateSku($product, $variantData['label'] ?? '');
                }
            }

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

    /**
     * Builds a readable, unique SKU such as `FER-A-BETON-BARRE-12-M-4F7K`.
     */
    private function generateSku(Product $product, string $label): string
    {
        $base = Str::upper(Str::limit(Str::slug($product->name), 20, ''));
        $labelPart = Str::upper(Str::limit(Str::slug($label), 20, ''));
        $prefix = trim($base.'-'.$labelPart, '-') ?: 'SKU';

        do {
            $sku = $prefix.'-'.Str::upper(Str::random(4));
        } while (ProductVariant::query()->where('sku', $sku)->exists());

        return $sku;
    }

    private function uniqueSlug(string $source, ?string $ignoreId = null): string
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
