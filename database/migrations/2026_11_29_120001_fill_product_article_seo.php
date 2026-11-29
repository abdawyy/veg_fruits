<?php

use App\Support\ProductArticleSeo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'seo_article')) {
            return;
        }

        if (DB::table('products')->count() === 0) {
            return;
        }

        ProductArticleSeo::applyToCatalogProducts();
    }

    public function down(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'seo_article')) {
            return;
        }

        DB::table('products')->update([
            'seo_keyword' => null,
            'seo_audience' => null,
            'seo_problem' => null,
            'seo_solution' => null,
            'seo_tone' => null,
            'seo_title' => null,
            'seo_article' => null,
        ]);
    }
};
