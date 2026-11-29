<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Support\ProduceSeoCopy;
use App\Support\ProductArticleSeo;
use App\Support\ProduceStockPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class ProduceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{fruits: list<array>, vegetables: list<array>} $catalog */
        $catalog = require database_path('seeders/Catalog/produce_items.php');

        $fruits = Category::query()->updateOrCreate(
            ['slug->en' => 'fruits'],
            [
                'name' => ['en' => 'Fruits', 'ar' => 'فواكه'],
                'slug' => ['en' => 'fruits', 'ar' => 'فواكه'],
                'is_active' => true,
            ],
        );

        $vegetables = Category::query()->updateOrCreate(
            ['slug->en' => 'vegetables'],
            [
                'name' => ['en' => 'Vegetables', 'ar' => 'خضروات'],
                'slug' => ['en' => 'vegetables', 'ar' => 'خضروات'],
                'is_active' => true,
            ],
        );

        $this->seedGroup($fruits->id, 'FRU', $catalog['fruits']);
        $this->seedGroup($vegetables->id, 'VEG', $catalog['vegetables']);

        if ($this->command !== null) {
            $this->command->call('aldawy:restore-product-image-urls');
        }
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: float, 4: ?float, 5: bool}>  $rows
     */
    private function seedGroup(int $categoryId, string $skuPrefix, array $rows): void
    {
        foreach ($rows as $row) {
            [$en, $ar, $suffix, $priceKg, $pricePiece, $byPiece] = $row;
            $sku = $skuPrefix.'-'.$suffix;
            $slugBase = Str::slug($en);
            $description = ProduceSeoCopy::forName($en);
            if ($description === null) {
                throw new RuntimeException('Missing SEO description for '.$en);
            }
            $article = ProductArticleSeo::forSku($sku);
            if ($article === null) {
                throw new RuntimeException('Missing article SEO for '.$sku);
            }

            Product::query()->updateOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $categoryId,
                    'name' => ['en' => $en, 'ar' => $ar],
                    'slug' => ['en' => $slugBase, 'ar' => $slugBase],
                    'description' => $description,
                    'seo_keyword' => $article['keyword'],
                    'seo_audience' => $article['audience'],
                    'seo_problem' => $article['problem'],
                    'seo_solution' => $article['solution'],
                    'seo_tone' => $article['tone'],
                    'seo_title' => $article['title'],
                    'seo_article' => $article['article'],
                    'image_url' => ProduceStockPhoto::urlFor($en, $sku),
                    'image_path' => null,
                    'price_per_kg' => $priceKg,
                    'price_per_piece' => $pricePiece,
                    'sell_by_piece' => $byPiece,
                    'is_active' => true,
                ],
            );
        }
    }
}
