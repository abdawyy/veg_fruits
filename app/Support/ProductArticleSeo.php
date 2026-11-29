<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Schema;

final class ProductArticleSeo
{
    /**
     * @return array<string, array{keyword: array{en: string, ar: string}, audience: array{en: string, ar: string}, problem: array{en: string, ar: string}, solution: array{en: string, ar: string}, tone: array{en: string, ar: string}, title: array{en: string, ar: string}, article: array{en: string, ar: string}}>
     */
    public static function all(): array
    {
        $path = database_path('seeders/Catalog/product_article_seo.json');
        if (! is_file($path)) {
            return [];
        }

        /** @var array<string, array{keyword: array{en: string, ar: string}, audience: array{en: string, ar: string}, problem: array{en: string, ar: string}, solution: array{en: string, ar: string}, tone: array{en: string, ar: string}, title: array{en: string, ar: string}, article: array{en: string, ar: string}}> $copy */
        $copy = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $copy;
    }

    /**
     * @return array{keyword: array{en: string, ar: string}, audience: array{en: string, ar: string}, problem: array{en: string, ar: string}, solution: array{en: string, ar: string}, tone: array{en: string, ar: string}, title: array{en: string, ar: string}, article: array{en: string, ar: string}}|null
     */
    public static function forSku(string $sku): ?array
    {
        return self::all()[$sku] ?? null;
    }

    /** Write the bilingual buying guide onto matching products. Prices and the short description stay as they are. */
    public static function applyToCatalogProducts(): int
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'seo_article')) {
            return 0;
        }

        $copy = self::all();
        $updated = 0;

        Product::query()->orderBy('id')->each(function (Product $product) use ($copy, &$updated): void {
            $sku = (string) $product->sku;
            if (! isset($copy[$sku])) {
                return;
            }

            $fields = $copy[$sku];
            $product->seo_keyword = $fields['keyword'];
            $product->seo_audience = $fields['audience'];
            $product->seo_problem = $fields['problem'];
            $product->seo_solution = $fields['solution'];
            $product->seo_tone = $fields['tone'];
            $product->seo_title = $fields['title'];
            $product->seo_article = $fields['article'];
            $product->save();
            $updated++;
        });

        return $updated;
    }

    public static function sanitize(string $html): string
    {
        $html = preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', '', $html) ?? $html;
        $html = strip_tags($html, '<p><h2><h3><ul><ol><li><strong><em><br>');
        $html = preg_replace('/<(p|h2|h3|ul|ol|li|strong|em|br)\b[^>]*>/i', '<$1>', $html) ?? $html;

        return trim($html);
    }
}
