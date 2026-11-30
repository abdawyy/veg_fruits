<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\ProductArticleSeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductArticleSeoPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_uses_the_bilingual_guide_title_and_body(): void
    {
        $copy = ProductArticleSeo::forSku('FRU-001');
        $this->assertNotNull($copy);

        $category = Category::query()->create([
            'name' => ['en' => 'Fruits', 'ar' => 'فواكه'],
            'slug' => ['en' => 'fruits', 'ar' => 'fruits'],
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => ['en' => 'Apple', 'ar' => 'تفاح'],
            'slug' => ['en' => 'apple', 'ar' => 'apple'],
            'description' => [
                'en' => 'Order Apple by the kilo from AL-DAWY, with delivery across Egypt. Crisp fruit for lunch.',
                'ar' => 'اطلب تفاح بالكيلو من الدوي مع توصيل في كل مصر. ثمرة مقرمشة لعلبة المدرسة.',
            ],
            'sku' => 'FRU-001',
            'price_per_kg' => 48,
            'is_active' => true,
            'seo_title' => $copy['title'],
            'seo_article' => $copy['article'],
        ]);

        $english = $this->get(route('store.product', $product));
        $english->assertOk();
        $english->assertSee('<title>'.$copy['title']['en'].' — AL-DAWY</title>', false);
        $english->assertSee('Order Apple by the kilo from AL-DAWY, with delivery across Egypt.', false);
        $english->assertDontSee('<h1>'.$copy['title']['en'].'</h1>', false);
        $html = $english->getContent();
        $offerAt = strpos($html, 'data-product-offer');
        $articleAt = strpos($html, 'class="seo-article');
        $this->assertNotFalse($offerAt);
        $this->assertNotFalse($articleAt);
        $this->assertLessThan($articleAt, $offerAt);

        $plain = trim(strip_tags((string) preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', '', $copy['article']['en'])));
        $snippet = mb_substr($plain, 0, 80);
        $english->assertSee($snippet, false);

        if (trim($copy['title']['ar']) !== '') {
            $arabic = $this->get(route('store.product', $product).'?locale=ar');
            $arabic->assertOk();
            $arabic->assertSee('<title>'.$copy['title']['ar'].' — AL-DAWY</title>', false);
            $arabicPlain = trim(strip_tags((string) preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', '', $copy['article']['ar'])));
            $arabic->assertSee(mb_substr($arabicPlain, 0, 40), false);
        }
    }
}
