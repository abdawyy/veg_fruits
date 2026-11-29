<?php

namespace Tests\Unit;

use App\Support\ProductArticleSeo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProductArticleSeoTest extends TestCase
{
    #[Test]
    public function test_every_catalog_sku_has_an_english_and_arabic_guide(): void
    {
        /** @var array{fruits: list<array{0: string, 1: string, 2: string}>, vegetables: list<array{0: string, 1: string, 2: string}>} $catalog */
        $catalog = require dirname(__DIR__, 2).'/database/seeders/Catalog/produce_items.php';
        $copy = ProductArticleSeo::all();

        $skus = [];
        foreach ($catalog['fruits'] as $row) {
            $skus[] = 'FRU-'.$row[2];
        }
        foreach ($catalog['vegetables'] as $row) {
            $skus[] = 'VEG-'.$row[2];
        }

        $this->assertSame($skus, array_keys($copy));

        foreach ($skus as $sku) {
            foreach (['keyword', 'audience', 'problem', 'solution', 'tone', 'title', 'article'] as $field) {
                $this->assertNotSame('', trim($copy[$sku][$field]['en']), $sku.' '.$field.' en');
                $this->assertNotSame('', trim($copy[$sku][$field]['ar']), $sku.' '.$field.' ar');
            }

            $this->assertStringStartsWith('<h1>', $copy[$sku]['article']['en']);
            $this->assertStringStartsWith('<h1>', $copy[$sku]['article']['ar']);
            $this->assertStringNotContainsString('<script', strtolower($copy[$sku]['article']['en']));
            $this->assertStringNotContainsString('<script', strtolower($copy[$sku]['article']['ar']));
        }
    }

    #[Test]
    public function test_article_html_drops_the_page_title_and_unsafe_markup(): void
    {
        $clean = ProductArticleSeo::sanitize('<h1>Title</h1><p onclick="alert(1)">Keep <strong>this</strong>.</p><script>alert(1)</script>');

        $this->assertStringNotContainsString('<h1>', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringContainsString('<p>Keep <strong>this</strong>.</p>', $clean);
    }
}
