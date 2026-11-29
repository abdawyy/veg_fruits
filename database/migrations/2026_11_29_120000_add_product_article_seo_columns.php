<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('seo_keyword')->nullable();
            $table->json('seo_audience')->nullable();
            $table->json('seo_problem')->nullable();
            $table->json('seo_solution')->nullable();
            $table->json('seo_tone')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_article')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'seo_keyword',
                'seo_audience',
                'seo_problem',
                'seo_solution',
                'seo_tone',
                'seo_title',
                'seo_article',
            ]);
        });
    }
};
