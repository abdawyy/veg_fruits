<?php

namespace App\Support\Analytics;

use App\Models\CartSession;
use App\Support\StoreCart;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class CartActivity
{
    public static function sync(): void
    {
        if (! self::ready()) {
            return;
        }

        $token = self::token();
        if ($token === null) {
            return;
        }

        $count = StoreCart::lineCount();
        $row = CartSession::query()->firstOrNew(['cart_token' => $token]);

        if (! $row->exists && $count === 0) {
            return;
        }

        if ($row->exists && $row->converted_at !== null && $count === 0) {
            $row->items_count = 0;
            $row->last_activity_at = now();
            $row->save();
            self::rotateToken();

            return;
        }

        if ($row->exists && $row->converted_at !== null && $count > 0) {
            self::rotateToken();
            $token = self::token();
            if ($token === null) {
                return;
            }
            $row = new CartSession(['cart_token' => $token]);
        }

        if ($row->first_added_at === null) {
            $row->first_added_at = now();
        }

        $row->user_id = auth()->id();
        $row->items_count = $count;
        $row->subtotal = $count > 0 ? StoreCart::subtotal() : 0;
        $row->last_activity_at = now();
        $row->save();
    }

    public static function converted(int $orderId): void
    {
        if (! self::ready()) {
            return;
        }

        self::sync();

        $token = self::token();
        if ($token === null) {
            return;
        }

        $row = CartSession::query()->where('cart_token', $token)->first();
        if ($row === null) {
            return;
        }

        $row->user_id = auth()->id() ?? $row->user_id;
        $row->order_id = $orderId;
        $row->converted_at = now();
        $row->last_activity_at = now();
        $row->save();
    }

    private static function token(): ?string
    {
        if (! session()->isStarted()) {
            return null;
        }

        $token = session('aldawy_cart_token');
        if (! is_string($token) || $token === '') {
            $token = (string) Str::uuid();
            session(['aldawy_cart_token' => $token]);
        }

        return $token;
    }

    private static function rotateToken(): void
    {
        session()->forget('aldawy_cart_token');
    }

    private static function ready(): bool
    {
        return Schema::hasTable('cart_sessions');
    }
}
