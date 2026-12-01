<?php

namespace App\Modules\Catalog\Services\Import;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Modules\Catalog\Services\ProductManagementService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Bulk upsert of products from import rows (one row = one variant).
 * Products are matched on slug; their variants on SKU. Variants absent from the file are kept.
 */
class ProductImportService
{
    public function __construct(private readonly ProductManagementService $productManagementService) {}

    /**
     * @param  list<array{line: int, data: array<string, string|null>}>  $rows
     * @return array{
     *     dry_run: bool,
     *     total_rows: int,
     *     products_created: int,
     *     products_updated: int,
     *     variants_created: int,
     *     variants_updated: int,
     *     errors: list<array{line: int, product: string|null, message: string}>
     * }
     */
    public function import(array $rows, bool $dryRun): array
    {
        $report = [
            'dry_run' => $dryRun,
            'total_rows' => count($rows),
            'products_created' => 0,
            'products_updated' => 0,
            'variants_created' => 0,
            'variants_updated' => 0,
            'errors' => [],
        ];

        $seenSkus = [];

        foreach ($this->groupByProduct($rows) as $slug => $group) {
            $errors = [];
            $parsed = $this->parseGroup($slug, $group, $seenSkus, $errors);

            if ($errors !== []) {
                array_push($report['errors'], ...$errors);

                continue;
            }

            try {
                $stats = DB::transaction(fn () => $this->apply($parsed, $dryRun));
            } catch (Throwable $exception) {
                $report['errors'][] = [
                    'line' => $group[0]['line'],
                    'product' => $parsed['name'],
                    'message' => $exception->getMessage(),
                ];

                continue;
            }

            foreach ($stats as $key => $value) {
                $report[$key] += $value;
            }
        }

        usort($report['errors'], fn (array $a, array $b) => $a['line'] <=> $b['line']);

        return $report;
    }

    /**
     * @param  list<array{line: int, data: array<string, string|null>}>  $rows
     * @return array<string, list<array{line: int, data: array<string, string|null>}>>
     */
    private function groupByProduct(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $key = Str::slug($row['data']['slug'] ?? $row['data']['name'] ?? '');
            $groups[$key !== '' ? $key : 'ligne-'.$row['line']][] = $row;
        }

        return $groups;
    }

    /**
     * @param  list<array{line: int, data: array<string, string|null>}>  $group
     * @param  array<string, true>  $seenSkus
     * @param  list<array{line: int, product: string|null, message: string}>  $errors
     * @return array<string, mixed>
     */
    private function parseGroup(string $slug, array $group, array &$seenSkus, array &$errors): array
    {
        $first = $group[0];
        $data = $first['data'];
        $name = $data['name'] ?? null;
        $fail = function (int $line, string $message) use (&$errors, $name) {
            $errors[] = ['line' => $line, 'product' => $name, 'message' => $message];
        };

        $product = Product::query()->where('slug', $slug)->first();

        if ($name === null && $product === null) {
            $fail($first['line'], 'Nom du produit manquant.');
        }

        $categoryValue = $data['category'] ?? null;
        if ($categoryValue === null && $product === null) {
            $fail($first['line'], 'Catégorie manquante.');
        }

        $attributes = [];
        foreach (['name', 'description', 'option_name'] as $column) {
            if (($data[$column] ?? null) !== null) {
                $attributes[$column] = $data[$column];
            }
        }

        if (($data['images'] ?? null) !== null) {
            $attributes['images'] = array_values(array_filter(array_map('trim', preg_split('/[|\r\n]+/', $data['images']))));
        }

        foreach (['is_featured', 'is_active'] as $column) {
            if (($data[$column] ?? null) !== null) {
                $flag = $this->parseBoolean($data[$column]);
                if ($flag === null) {
                    $fail($first['line'], "Valeur booléenne invalide pour « {$column} » : {$data[$column]}.");
                } else {
                    $attributes[$column] = $flag;
                }
            }
        }

        $variants = [];
        $existingBySku = $product ? $product->variants()->get()->keyBy('sku') : collect();

        foreach ($group as $row) {
            $variant = $this->parseVariant($row, $existingBySku, $seenSkus, $fail);
            if ($variant !== null) {
                $variants[] = $variant;
            }
        }

        if ($variants === [] && $product === null && $errors === []) {
            $fail($first['line'], 'Aucune variante (SKU, prix) pour ce produit.');
        }

        return [
            'slug' => $slug,
            'name' => $name ?? $product?->name,
            'product' => $product,
            'category' => $categoryValue,
            'attributes' => $attributes,
            'variants' => $variants,
        ];
    }

    /**
     * @param  array{line: int, data: array<string, string|null>}  $row
     * @param  Collection<string, ProductVariant>  $existingBySku
     * @param  array<string, true>  $seenSkus
     * @return array<string, mixed>|null
     */
    private function parseVariant(array $row, $existingBySku, array &$seenSkus, callable $fail): ?array
    {
        $data = $row['data'];
        $line = $row['line'];
        $sku = $data['sku'] ?? null;

        if ($sku === null) {
            $fail($line, 'SKU manquant.');

            return null;
        }

        if (isset($seenSkus[$sku])) {
            $fail($line, "SKU « {$sku} » en double dans le fichier.");

            return null;
        }

        $price = $this->parseMoney($data['price'] ?? null);
        if ($price === null) {
            $fail($line, 'Prix manquant ou invalide.');

            return null;
        }

        $existing = $existingBySku->get($sku);

        $compareAt = $existing?->compare_at_price;
        if (($data['compare_at_price'] ?? null) !== null) {
            $compareAt = $this->parseMoney($data['compare_at_price']);
            if ($compareAt === null) {
                $fail($line, 'Prix barré invalide.');

                return null;
            }
        }

        $stock = $existing?->stock_quantity ?? 0;
        if (($data['stock_quantity'] ?? null) !== null) {
            $stock = $this->parseMoney($data['stock_quantity']);
            if ($stock === null) {
                $fail($line, 'Stock invalide.');

                return null;
            }
        }

        $isActive = $existing?->is_active ?? true;
        if (($data['variant_is_active'] ?? null) !== null) {
            $isActive = $this->parseBoolean($data['variant_is_active']);
            if ($isActive === null) {
                $fail($line, 'Valeur booléenne invalide pour « variant_is_active ».');

                return null;
            }
        }

        if ($existing === null && ProductVariant::query()->where('sku', $sku)->exists()) {
            $fail($line, "Le SKU « {$sku} » appartient déjà à un autre produit.");

            return null;
        }

        $seenSkus[$sku] = true;

        return [
            'id' => $existing?->id,
            'label' => $data['variant_label'] ?? $existing?->label ?? $sku,
            'sku' => $sku,
            'unit' => $data['unit'] ?? $existing?->unit ?? 'pièce',
            'price' => $price,
            'compare_at_price' => $compareAt,
            'stock_quantity' => $stock,
            'is_active' => $isActive,
        ];
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array{products_created: int, products_updated: int, variants_created: int, variants_updated: int}
     */
    private function apply(array $parsed, bool $dryRun): array
    {
        /** @var Product|null $product */
        $product = $parsed['product'];
        $variants = $parsed['variants'];

        $updatedCount = count(array_filter($variants, fn (array $variant) => $variant['id'] !== null));
        $stats = [
            'products_created' => $product ? 0 : 1,
            'products_updated' => $product ? 1 : 0,
            'variants_created' => count($variants) - $updatedCount,
            'variants_updated' => $updatedCount,
        ];

        $category = $this->resolveCategory($parsed['category'], $dryRun);
        $data = $parsed['attributes'];
        if ($category !== null) {
            $data['category_id'] = $category->id;
        }

        if ($dryRun) {
            return $stats;
        }

        if ($product === null) {
            $this->productManagementService->create([
                ...$data,
                'name' => $data['name'],
                'slug' => $parsed['slug'],
                'variants' => $variants,
            ]);

            return $stats;
        }

        $importedIds = array_filter(array_column($variants, 'id'));
        $kept = $product->variants()
            ->whereNotIn('id', $importedIds)
            ->get()
            ->map(fn (ProductVariant $variant) => $variant->only([
                'id', 'label', 'sku', 'unit', 'price', 'compare_at_price', 'stock_quantity', 'is_active',
            ]))
            ->all();

        $this->productManagementService->update($product, [
            ...$data,
            'variants' => [...$variants, ...$kept],
        ]);

        return $stats;
    }

    private function resolveCategory(?string $value, bool $dryRun): ?Category
    {
        if ($value === null) {
            return null;
        }

        $category = Category::query()
            ->where('slug', Str::slug($value))
            ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($value)])
            ->first();

        if ($category !== null || $dryRun) {
            return $category;
        }

        $slug = Str::slug($value);
        if ($slug === '') {
            throw new InvalidArgumentException('Nom de catégorie invalide.');
        }

        return Category::query()->create([
            'name' => $value,
            'slug' => $slug,
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }

    private function parseBoolean(string $value): ?bool
    {
        return match (mb_strtolower(trim($value))) {
            '1', 'true', 'vrai', 'oui', 'yes', 'y', 'actif', 'x' => true,
            '0', 'false', 'faux', 'non', 'no', 'n', 'inactif' => false,
            default => null,
        };
    }

    private function parseMoney(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $clean = str_replace(["\u{00A0}", ' ', 'FCFA', 'CFA', 'fcfa'], '', $value);
        $clean = str_replace(',', '.', $clean);

        if (! is_numeric($clean) || (float) $clean < 0) {
            return null;
        }

        return (int) round((float) $clean);
    }
}
