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
        // The previous fill already wrote catalog guides. Rolling back does not restore the shorter Arabic drafts.
    }
};
