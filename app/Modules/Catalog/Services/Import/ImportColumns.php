<?php

namespace App\Modules\Catalog\Services\Import;

use Illuminate\Support\Str;

/**
 * Canonical columns of a product import file and the header spellings (FR/EN) mapped onto them.
 * One row = one variant; the product columns are repeated on each row of the same product.
 */
final class ImportColumns
{
    public const TABLE = 'products_import';

    /** @var array<string, list<string>> */
    private const ALIASES = [
        'name' => ['name', 'nom', 'produit', 'nom_produit', 'product', 'product_name'],
        'slug' => ['slug'],
        'category' => ['category', 'categorie', 'category_name', 'category_slug'],
        'description' => ['description'],
        'option_name' => ['option_name', 'option', 'nom_option', 'nom_de_l_option'],
        'images' => ['images', 'image', 'photos', 'photo'],
        'is_featured' => ['is_featured', 'featured', 'vedette', 'mis_en_avant'],
        'is_active' => ['is_active', 'active', 'actif', 'produit_actif'],
        'sku' => ['sku', 'reference', 'ref'],
        'variant_label' => ['variant_label', 'label', 'libelle', 'variante', 'libelle_variante'],
        'unit' => ['unit', 'unite'],
        'price' => ['price', 'prix'],
        'compare_at_price' => ['compare_at_price', 'prix_barre', 'ancien_prix'],
        'stock_quantity' => ['stock_quantity', 'stock', 'quantite'],
        'variant_is_active' => ['variant_is_active', 'variante_active', 'variant_active'],
    ];

    /** Canonical name for a raw header, or null when the header is not recognised. */
    public static function canonical(string $header): ?string
    {
        $normalized = trim(Str::of(Str::ascii($header))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->toString(), '_');

        foreach (self::ALIASES as $canonical => $aliases) {
            if (in_array($normalized, $aliases, true)) {
                return $canonical;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::ALIASES);
    }
}
