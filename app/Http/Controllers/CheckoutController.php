<?php

namespace App\Http\Controllers;

use App\Actions\Orders\CreateOrderAction;
use App\DTO\CreateOrderPayload;
use App\DTO\OrderLineDraftDto;
use App\Models\City;
use App\Models\Order;
use App\Models\ProduceBox;
use App\Models\Product;
use App\Models\User;
use App\Payments\PaymentGatewayResolver;
use App\Services\Coupons\ApplyCouponService;
use App\Services\Money\DecimalMath;
use App\Support\Analytics\CartActivity;
use App\Support\MinimumOrder;
use App\Support\StoreCart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CheckoutController extends Controller
{
    public function store(Request $request, CreateOrderAction $createOrder, PaymentGatewayResolver $paymentGateways): RedirectResponse
    {
        if ($request->session()->get('checkout_in_flight')) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['cart' => __('aldawy.checkout_duplicate_or_expired')]);
        }

        $data = $request->validate([
            'checkout_nonce' => ['required', 'string', 'size:40'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'shipping_address_line1' => ['required', 'string', 'max:255'],
            'shipping_address_line2' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_keys($paymentGateways->optionsForCheckout()))],
        ]);

        $sessionNonce = $request->session()->pull('checkout_nonce');
        if (
            ! is_string($sessionNonce)
            || ! hash_equals($sessionNonce, $data['checkout_nonce'])
        ) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['cart' => __('aldawy.checkout_duplicate_or_expired')])
                ->withInput();
        }

        $city = City::query()->whereKey((int) $data['city_id'])->where('is_active', true)->first();
        if ($city === null) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['city_id' => __('aldawy.checkout_city_invalid')])
                ->withInput();
        }

        $rows = StoreCart::resolved();
        if ($rows->isEmpty()) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['cart' => __('aldawy.checkout_cart_empty')]);
        }

        if (StoreCart::hasDroppedLines()) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['cart' => __('aldawy.checkout_cart_changed')]);
        }

        if (StoreCart::hasPriceChanges()) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['cart' => __('aldawy.checkout_price_changed')])
                ->withInput();
        }

        $shortfall = MinimumOrder::shortfall(StoreCart::subtotal());
        if ($shortfall !== null) {
            return redirect()
                ->route('store.cart')
                ->withErrors(['cart' => __('aldawy.checkout_min_order', MinimumOrder::messageReplacements($shortfall))])
                ->withInput();
        }

        $request->session()->put('checkout_in_flight', true);

        $draftLines = [];
        foreach ($rows as $row) {
            if (($row['kind'] ?? StoreCart::KIND_PRODUCT) === StoreCart::KIND_BOX) {
                /** @var ProduceBox $box */
                $box = $row['produce_box'];
                $unitPrice = DecimalMath::normalizeNumericString((string) $box->price);
                $draftLines[] = new OrderLineDraftDto(
                    productId: null,
                    produceBoxId: $box->id,
                    productNameSnapshot: $box->getTranslations('name'),
                    unit: 'box',
                    quantity: $row['quantity'],
                    services: [],
                    packaging: '',
                    unitPrice: $unitPrice,
                    servicesSurchargeTotal: '0',
                );

                continue;
            }

            /** @var Product $product */
            $product = $row['product'];
            $servicesMap = [];
            foreach ($row['preparation_services'] as $ps) {
                $servicesMap[$ps->code] = true;
            }
            $pkg = $row['packaging_type'];
            $packagingCode = $pkg ? (string) $pkg->code : '';
            $extras = bcadd($row['services_surcharge'], $row['packaging_surcharge'], 4);
            $unit = $row['unit'];
            $origin = $row['origin'] ?? $product->defaultOrigin();
            $unitPrice = StoreCart::unitPriceForProduct($product, $unit, $origin);
            if ($unitPrice === null) {
                return redirect()
                    ->route('store.cart')
                    ->withErrors(['cart' => __('aldawy.checkout_cart_changed')]);
            }

            $draftLines[] = new OrderLineDraftDto(
                productId: $product->id,
                produceBoxId: null,
                productNameSnapshot: $product->getTranslations('name'),
                unit: $unit,
                quantity: $row['quantity'],
                services: $servicesMap,
                packaging: $packagingCode,
                unitPrice: $unitPrice,
                servicesSurchargeTotal: $extras,
                origin: $origin,
            );
        }

        $email = $data['customer_email'] ?? null;
        if ($email === null || $email === '') {
            $email = $request->user()?->email;
        }

        $subtotal = StoreCart::subtotal();
        $couponId = null;
        $discountAmount = '0';
        $couponCode = StoreCart::couponCode();
        if ($couponCode !== null && bccomp($subtotal, '0', 4) > 0) {
            $applied = app(ApplyCouponService::class)->execute($couponCode, $subtotal);
            $couponId = $applied['coupon']->id;
            $discountAmount = $applied['discount'];
        }

        $payload = new CreateOrderPayload(
            userId: $request->user()?->id,
            cityId: (int) $data['city_id'],
            shippingAddressLine1: $data['shipping_address_line1'],
            shippingAddressLine2: $data['shipping_address_line2'] ?? null,
            customerPhone: $data['customer_phone'],
            customerName: $data['customer_name'] ?? null,
            customerEmail: $email,
            packagingCode: '',
            packagingFee: '0',
            lines: $draftLines,
            notes: $data['notes'] ?? null,
            paymentGatewayId: $data['payment_method'],
            couponId: $couponId,
            discountAmount: $discountAmount,
        );

        try {
            $order = $createOrder->execute($payload);
        } finally {
            $request->session()->forget('checkout_in_flight');
        }

        CartActivity::converted($order->id);
        StoreCart::clear();

        $request->session()->put('checkout_order_id', $order->id);
        if ($request->user() === null) {
            $request->session()->put('link_guest_order_id', $order->id);
        } else {
            $this->saveDefaultDeliveryAddress($request->user(), $data);
        }

        return redirect()->route('store.checkout.thanks');
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $id = $request->session()->get('checkout_order_id');
        if (! $id) {
            return redirect()->route('store.shop')->with('status', __('aldawy.checkout_session_expired'));
        }

        $order = Order::query()->with(['items', 'city'])->findOrFail((int) $id);

        return view('store.checkout-thanks', [
            'order' => $order,
            'showGuestAccountNudge' => ! $request->user() && $order->user_id === null,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function saveDefaultDeliveryAddress(User $user, array $data): void
    {
        $user->forceFill([
            'default_city_id' => (int) $data['city_id'],
            'default_address_line1' => $data['shipping_address_line1'],
            'default_address_line2' => $data['shipping_address_line2'] ?? null,
        ])->save();
    }
}
