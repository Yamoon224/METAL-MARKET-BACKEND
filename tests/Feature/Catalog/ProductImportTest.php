<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private const CSV = <<<'CSV'
name;category;option_name;sku;variant_label;price;stock_quantity
Paire Nike;Chaussures;Pointure;NIKE-38;38;45 000;5
Paire Nike;Chaussures;Pointure;NIKE-40;40;45000;3
Ciment Portland;Construction;;CIM-50;Sac 50 kg;"6500,50";100
CSV;

    private function upload(string $content, string $name, bool $dryRun = false)
    {
        return $this->postJson('/api/admin/products/import', [
            'file' => UploadedFile::fake()->createWithContent($name, $content),
            'dry_run' => $dryRun,
        ]);
    }

    public function test_csv_import_creates_products_with_variants_and_categories(): void
    {
        $this->actingAsAdmin();

        $this->upload(self::CSV, 'produits.csv')
            ->assertOk()
            ->assertJsonPath('products_created', 2)
            ->assertJsonPath('variants_created', 3)
            ->assertJsonPath('errors', []);

        $nike = Product::where('slug', 'paire-nike')->firstOrFail();
        $this->assertSame('Pointure', $nike->option_name);
        $this->assertCount(2, $nike->variants);
        $this->assertSame(45000, $nike->variants->firstWhere('sku', 'NIKE-38')->price);
        $this->assertSame(6501, ProductVariant::where('sku', 'CIM-50')->value('price'));
        $this->assertDatabaseHas('categories', ['name' => 'Chaussures']);
    }

    public function test_dry_run_reports_without_writing(): void
    {
        $this->actingAsAdmin();

        $this->upload(self::CSV, 'produits.csv', true)
            ->assertOk()
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('products_created', 2);

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_reimport_updates_existing_product_and_keeps_other_variants(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create(['name' => 'Chaussures']);
        $product = Product::factory()->for($category)->create(['name' => 'Paire Nike', 'slug' => 'paire-nike']);
        ProductVariant::factory()->for($product)->create(['sku' => 'NIKE-38', 'price' => 1, 'stock_quantity' => 9]);
        ProductVariant::factory()->for($product)->create(['sku' => 'NIKE-42', 'price' => 1]);

        $this->upload("name;sku;price\nPaire Nike;NIKE-38;50000\nPaire Nike;NIKE-44;50000", 'p.csv')
            ->assertOk()
            ->assertJsonPath('products_updated', 1)
            ->assertJsonPath('variants_updated', 1)
            ->assertJsonPath('variants_created', 1);

        $this->assertSame(['NIKE-38', 'NIKE-42', 'NIKE-44'], $product->variants()->orderBy('sku')->pluck('sku')->all());
        $this->assertSame(50000, ProductVariant::where('sku', 'NIKE-38')->value('price'));
        $this->assertSame(9, ProductVariant::where('sku', 'NIKE-38')->value('stock_quantity'));
    }

    public function test_invalid_rows_are_reported_and_valid_products_still_imported(): void
    {
        $this->actingAsAdmin();

        $this->upload("name;category;sku;price\nBon;Cat;OK-1;100\nMauvais;Cat;BAD-1;abc", 'p.csv')
            ->assertOk()
            ->assertJsonPath('products_created', 1)
            ->assertJsonPath('errors.0.line', 3)
            ->assertJsonPath('errors.0.product', 'Mauvais');

        $this->assertDatabaseMissing('products', ['slug' => 'mauvais']);
    }

    public function test_sql_insert_import(): void
    {
        $this->actingAsAdmin();

        $sql = <<<'SQL'
-- export
INSERT INTO `products_import` (`name`, `category`, `sku`, `price`, `stock_quantity`, `description`) VALUES
('Pointes d''acier', 'Quincaillerie', 'PT-1', 1200, 10, 'Boîte; 500 g'),
('Pointes d''acier', 'Quincaillerie', 'PT-2', 2200, NULL, NULL);
SQL;

        $this->upload($sql, 'dump.sql')
            ->assertOk()
            ->assertJsonPath('products_created', 1)
            ->assertJsonPath('variants_created', 2);

        $this->assertSame('Boîte; 500 g', Product::where('slug', 'pointes-dacier')->value('description'));
    }

    public function test_sql_with_other_statements_is_rejected(): void
    {
        $this->actingAsAdmin();

        $this->upload("DROP TABLE users;\nINSERT INTO products_import (name) VALUES ('x');", 'evil.sql')
            ->assertUnprocessable();

        $this->upload("INSERT INTO products_import (name, sku) VALUES ('x', (SELECT 1));", 'evil.sql')
            ->assertUnprocessable();
    }

    public function test_xlsx_import(): void
    {
        $this->actingAsAdmin();

        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Nom', 'Catégorie', 'SKU', 'Prix', 'Stock']));
        $writer->addRow(Row::fromValues(['Casque', 'Sécurité', 'CAS-1', 7500, 12]));
        $writer->close();

        $this->postJson('/api/admin/products/import', [
            'file' => new UploadedFile($path, 'produits.xlsx', null, null, true),
        ])->assertOk()->assertJsonPath('products_created', 1);

        $this->assertSame(7500, ProductVariant::where('sku', 'CAS-1')->value('price'));
    }

    public function test_guests_cannot_import(): void
    {
        $this->postJson('/api/admin/products/import')->assertUnauthorized();
    }
}
