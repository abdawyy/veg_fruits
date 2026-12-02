<?php

namespace Tests\Feature;

use App\Models\CartSession;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class AbandonedCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_to_the_cart_is_counted_until_the_person_orders(): void
    {
        Notification::fake();

        User::factory()->create([
            'email' => 'admin-test@example.test',
            'is_admin' => true,
        ]);

        $category = Category::query()->create([
            'name' => ['en' => 'Produce', 'ar' => 'خضار'],
            'slug' => ['en' => 'produce', 'ar' => 'produce'],
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => ['en' => 'Tomato', 'ar' => 'طماطم'],
            'slug' => ['en' => 'tomato', 'ar' => 'tomato'],
            'description' => ['en' => 'Fresh', 'ar' => 'طازج'],
            'sku' => 'TST-TOM-CART',
            'price_per_kg' => 10,
            'is_active' => true,
        ]);

        $city = City::query()->create([
            'code' => 'test-city-cart',
            'name' => ['en' => 'Test City', 'ar' => 'مدينة اختبار'],
            'shipping_fee' => '15.0000',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->post(route('store.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'kg',
            'quantity' => 1,
        ])->assertRedirect();

        $this->assertSame(1, CartSession::query()->whereNull('converted_at')->count());
        $this->assertSame(1, CartSession::query()->where('items_count', '>', 0)->count());

        $this->get(route('store.cart'))->assertOk();

        $this->post(route('store.checkout.store'), [
            'checkout_nonce' => session('checkout_nonce'),
            'payment_method' => 'cod',
            'city_id' => $city->id,
            'shipping_address_line1' => '12 Nile Street',
            'customer_phone' => '01001234567',
            'customer_name' => 'Test Customer',
            'customer_email' => 'buyer@example.test',
        ])->assertRedirect(route('store.checkout.thanks'));

        $this->assertSame(0, CartSession::query()->whereNull('converted_at')->count());
        $this->assertSame(0, CartSession::query()->where('items_count', '>', 0)->count());

        $this->flushSession();

        $this->post(route('store.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'kg',
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertSame(1, CartSession::query()->whereNull('converted_at')->count());
        $this->assertSame(2, CartSession::query()->count());
    }
}
