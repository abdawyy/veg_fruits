<?php

namespace Tests\Feature;

use App\Models\HomeBanner;
use App\Support\HomeBannerSeoCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HomeBannerSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_lead_banner_supplies_the_home_page_search_text(): void
    {
        $mango = HomeBannerSeoCopy::forTitle('This season: Egyptian mango');
        $vegetables = HomeBannerSeoCopy::forTitle('Farm-fresh vegetables');
        $this->assertNotNull($mango);
        $this->assertNotNull($vegetables);
        $this->assertLessThanOrEqual(160, mb_strlen($mango['meta_description']['en']));
        $this->assertLessThanOrEqual(160, mb_strlen($mango['meta_description']['ar']));
        $this->assertLessThanOrEqual(160, mb_strlen($vegetables['meta_description']['en']));
        $this->assertLessThanOrEqual(160, mb_strlen($vegetables['meta_description']['ar']));

        HomeBanner::query()->create([
            'sort_order' => 0,
            'is_active' => true,
            'title' => ['en' => 'This season: Egyptian mango', 'ar' => 'موسم المانجو المصري'],
            'subtitle' => ['en' => 'Sweet fruit', 'ar' => 'فاكهة حلوة'],
            'badge_text' => ['en' => 'Hot now', 'ar' => 'الأكثر طلباً'],
            'cta_label' => ['en' => 'Shop mango', 'ar' => 'تسوق المانجو'],
            'cta_url' => '/shop',
            'image_url' => 'https://example.com/mango.jpg',
            'meta_title' => $mango['meta_title'],
            'meta_description' => $mango['meta_description'],
        ]);

        $this->get(route('store.home'))
            ->assertOk()
            ->assertSee('<title>'.$mango['meta_title']['en'].' — AL-DAWY</title>', false)
            ->assertSee('content="'.$mango['meta_description']['en'].'"', false)
            ->assertSee('alt="'.$mango['meta_title']['en'].'"', false);

        $this->get(route('store.home', ['locale' => 'ar']))
            ->assertOk()
            ->assertSee('content="'.$mango['meta_description']['ar'].'"', false)
            ->assertSee('alt="'.$mango['meta_title']['ar'].'"', false);
    }
}
