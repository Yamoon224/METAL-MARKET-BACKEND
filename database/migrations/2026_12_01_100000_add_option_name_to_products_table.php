<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Name of the option the variants differ by (e.g. "Pointure", "Taille", "Couleur").
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('option_name')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('option_name');
        });
    }
};
