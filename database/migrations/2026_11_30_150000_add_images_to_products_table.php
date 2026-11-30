<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ordered gallery of image URLs. `image_path` stays the cover image (always the first one),
     * so every existing consumer of `image_path` keeps working.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('images')->nullable()->after('image_path');
        });

        DB::table('products')->whereNotNull('image_path')->orderBy('id')->each(function ($product) {
            DB::table('products')->where('id', $product->id)->update(['images' => json_encode([$product->image_path])]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('images');
        });
    }
};
