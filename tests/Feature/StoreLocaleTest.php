<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StoreLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_shop_opens_in_arabic_and_can_switch_to_english(): void
    {
        $this->flushSession();

        $this->get(route('store.home'))
            ->assertOk()
            ->assertSee('lang="ar-EG"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('المتجر', false);

        $this->get(route('store.home', ['locale' => 'en']))
            ->assertOk()
            ->assertSee('lang="en-EG"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Shop', false);

        $this->get(route('store.home'))
            ->assertOk()
            ->assertSee('lang="en-EG"', false)
            ->assertSee('dir="ltr"', false);
    }
}
