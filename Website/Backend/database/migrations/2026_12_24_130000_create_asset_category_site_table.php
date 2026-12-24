<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CC-27 (D19): the asset categories, sub categories and types each site uses. There is still one
 * shared tree; a site ticks its part of it.
 *
 * The rows are added in 2026_12_24_130100_give_every_site_the_whole_asset_category_tree.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('asset_category_site', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_category_id')->constrained('asset_categories')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['site_id', 'asset_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_category_site');
    }
};
