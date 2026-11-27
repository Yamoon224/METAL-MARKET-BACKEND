<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Fer & acier' => ['icon' => '🔩', 'products' => [
                ['Fer à béton haute adhérence', true, [['Ø8 — barre 12 m', 'barre', 3500, 4000], ['Ø10 — barre 12 m', 'barre', 5200, null], ['Ø12 — barre 12 m', 'barre', 7400, 8200], ['Ø16 — barre 12 m', 'barre', 13000, null]]],
                ['Fil de fer recuit', false, [['Rouleau 25 kg', 'rouleau', 28000, null]]],
            ]],
            'Tôles & couverture' => ['icon' => '🏠', 'products' => [
                ['Bac acier prélaqué', true, [['0,40 mm — 3 m', 'feuille', 9500, 11000], ['0,40 mm — 4 m', 'feuille', 12500, null]]],
                ['Tôle ondulée galvanisée', false, [['3 m', 'feuille', 6500, null]]],
            ]],
            'Tubes & profilés' => ['icon' => '📏', 'products' => [
                ['Tube carré 40x40', false, [['6 m', 'barre', 14500, null]]],
            ]],
            'Construction' => ['icon' => '🧱', 'products' => [
                ['Ciment CPJ 42,5', true, [['Sac 50 kg', 'sac', 5500, 6000]]],
            ]],
            'Quincaillerie' => ['icon' => '🔧', 'products' => [
                ['Clous 70 mm', false, [['Paquet 1 kg', 'paquet', 1500, null]]],
            ]],
            'Outillage & sécurité' => ['icon' => '🦺', 'products' => [
                ['Casque de chantier', false, [['Standard', 'pièce', 3000, null]]],
            ]],
        ];

        $order = 0;
        foreach ($categories as $name => $data) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'icon' => $data['icon'], 'sort_order' => $order++, 'is_active' => true],
            );

            foreach ($data['products'] as [$productName, $featured, $variants]) {
                $product = Product::updateOrCreate(
                    ['slug' => Str::slug($productName)],
                    ['category_id' => $category->id, 'name' => $productName, 'is_featured' => $featured, 'is_active' => true],
                );

                foreach ($variants as [$label, $unit, $price, $compareAt]) {
                    $product->variants()->updateOrCreate(
                        ['sku' => Str::upper(Str::slug($productName.'-'.$label))],
                        ['label' => $label, 'unit' => $unit, 'price' => $price, 'compare_at_price' => $compareAt, 'stock_quantity' => 200, 'is_active' => true],
                    );
                }
            }
        }

        Banner::updateOrCreate(['title' => 'Fer à béton du Ø 8 au Ø 16'], [
            'subtitle' => 'Barres de 12 m livrées sur chantier', 'discount_label' => "Jusqu'à -15%",
            'cta_label' => 'Voir le fer à béton', 'cta_link' => '/categories/fer-acier', 'sort_order' => 0, 'is_active' => true,
        ]);
        Banner::updateOrCreate(['title' => 'Tôles et bac acier pour une toiture solide'], [
            'subtitle' => 'Couleurs et longueurs au choix', 'discount_label' => "Jusqu'à -18%",
            'cta_label' => 'Voir les toitures', 'cta_link' => '/categories/toles-couverture', 'sort_order' => 1, 'is_active' => true,
        ]);
    }
}
