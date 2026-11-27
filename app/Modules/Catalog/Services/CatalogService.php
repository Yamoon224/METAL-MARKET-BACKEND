<?php

namespace App\Modules\Catalog\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CatalogService
{
    /**
     * @return Collection<int, Category>
     */
    public function activeCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{category?: string, q?: string, sort?: string, on_sale?: bool}  $filters
     */
    public function paginateProducts(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'variants'])
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true));

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn (Builder $query) => $query->where('slug', $filters['category']));
        }

        if (! empty($filters['q'])) {
            $query->where('name', 'like', '%'.$filters['q'].'%');
        }

        if (! empty($filters['on_sale'])) {
            $query->whereHas('variants', function (Builder $query) {
                $query->where('is_active', true)
                    ->whereNotNull('compare_at_price')
                    ->whereColumn('compare_at_price', '>', 'price');
            });
        }

        $this->applySort($query, $filters['sort'] ?? 'newest');

        return $query->paginate(15)->withQueryString();
    }

    public function findActiveProductBySlug(string $slug): ?Product
    {
        return Product::query()
            ->with(['category', 'variants'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->first();
    }

    /**
     * @return Collection<int, Product>
     */
    public function featuredProducts(int $limit = 8): Collection
    {
        return Product::query()
            ->with(['category', 'variants'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    private function applySort(Builder $query, string $sort): void
    {
        $minPriceSubquery = ProductVariant::selectRaw('min(price)')
            ->whereColumn('product_id', 'products.id')
            ->where('is_active', true);

        match ($sort) {
            'price_asc' => $query->orderBy($minPriceSubquery),
            'price_desc' => $query->orderByDesc($minPriceSubquery),
            default => $query->latest(),
        };
    }
}
