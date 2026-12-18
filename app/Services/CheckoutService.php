<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private CartService $carts, private CouponService $coupons)
    {
    }

    public function validateCart(array $cart): void
    {
        if ($cart['items'] === []) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty. Add a product to continue.']);
        }

        if ($cart['has_stock_issues']) {
            throw ValidationException::withMessages(['cart' => 'Some items are unavailable in the quantities you chose. Update your cart to continue.']);
        }
    }

    public function quote(User $user, array $cart, ?string $couponCode, bool $lockCoupon = false): array
    {
        $subtotal = BigDecimal::of($cart['subtotal']);
        $applied = $couponCode === null ? null : $this->coupons->evaluate($couponCode, $user, $subtotal, $lockCoupon);
        $discount = $applied['discount'] ?? BigDecimal::of('0.00');
        $shipping = $this->shippingCharge($subtotal);
        $amounts = [
            'currency' => config('checkout.currency'),
            'subtotal' => (string) $subtotal,
            'discount_amount' => (string) $discount,
            'shipping_amount' => (string) $shipping,
            'total_amount' => (string) $subtotal->minus($discount)->plus($shipping),
        ];

        $lines = array_map(fn (array $item) => [
            $item['id'], $item['product_id'], $item['quantity'], $item['unit_price'],
        ], $cart['items']);

        return $amounts + [
            'coupon' => $applied['coupon'] ?? null,
            'fingerprint' => hash('sha256', json_encode([$lines, $amounts, $applied['coupon']->id ?? null], JSON_THROW_ON_ERROR)),
        ];
    }

    public function placeOrder(User $user, array $input, ?string $couponCode): Order
    {
        return DB::transaction(function () use ($user, $input, $couponCode) {
            // Cart and address writes also serialize on the owner's row.
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($owner->is_active && ! $owner->isAdmin(), 403);

            $existing = $owner->orders()->where('submission_token', $input['submission_token'])->first();
            if ($existing !== null) {
                return $existing;
            }

            $cart = $owner->cart()->first();
            $snapshot = $this->carts->forOrder($cart);
            $this->validateCart($snapshot);

            $shipping = $this->address($owner, (int) $input['shipping_address_id'], 'shipping_address_id');
            $billing = $input['same_as_shipping'] ? $shipping
                : $this->address($owner, (int) $input['billing_address_id'], 'billing_address_id');
            $quote = $this->quote($owner, $snapshot, $couponCode, lockCoupon: true);

            if (! hash_equals($quote['fingerprint'], $input['quote'])) {
                throw ValidationException::withMessages(['cart' => 'Your cart or checkout total changed. Review the updated summary and place your order again.']);
            }

            $coupon = $quote['coupon'];
            $order = $owner->orders()->create([
                'order_number' => (string) Str::ulid(),
                'submission_token' => $input['submission_token'],
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'currency' => $quote['currency'],
                'subtotal' => $quote['subtotal'],
                'discount_amount' => $quote['discount_amount'],
                'shipping_amount' => $quote['shipping_amount'],
                'total_amount' => $quote['total_amount'],
                'payment_method' => Order::CASH_ON_DELIVERY,
                'payment_status' => Order::PAYMENT_PENDING,
                'order_status' => Order::ORDER_PLACED,
                'shipping_address_snapshot' => $shipping->snapshot(),
                'billing_address_snapshot' => $billing->snapshot(),
                'notes' => $input['notes'] ?? null,
            ]);

            foreach ($snapshot['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'product_sku' => $item['sku'],
                    'product_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);
                Product::query()->whereKey($item['product_id'])->decrement('stock_quantity', $item['quantity']);
            }

            if ($coupon !== null) {
                $order->couponUsage()->create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $owner->id,
                    'discount_amount' => $quote['discount_amount'],
                ]);
            }

            $cart->items()->delete();

            return $order;
        }, 3);
    }

    private function shippingCharge(BigDecimal $subtotal): BigDecimal
    {
        $threshold = config('checkout.free_shipping_subtotal');
        if ($threshold !== null && $threshold !== '' && $subtotal->isGreaterThanOrEqualTo($threshold)) {
            return BigDecimal::of('0.00');
        }

        return BigDecimal::max('0.00', BigDecimal::of(config('checkout.shipping_charge'))->toScale(2, RoundingMode::HALF_UP));
    }

    private function address(User $owner, int $id, string $field): Address
    {
        $address = $owner->addresses()->find($id);

        if ($address === null) {
            throw ValidationException::withMessages([$field => 'Choose one of your saved addresses.']);
        }

        return $address;
    }
}
