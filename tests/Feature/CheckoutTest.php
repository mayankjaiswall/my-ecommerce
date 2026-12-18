<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_page_links_to_checkout(): void
    {
        $this->get(route('cart'))->assertOk()->assertSee('Proceed to checkout')
            ->assertSee(route('checkout'), false);
    }

    public function test_guest_logs_in_and_returns_to_checkout(): void
    {
        $user = User::factory()->create(['password' => 'local-test-password']);

        $this->get(route('checkout'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'local-test-password'])
            ->assertRedirect(route('checkout'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_registers_and_returns_to_checkout(): void
    {
        $this->get(route('checkout'))->assertRedirect(route('login'));
        $this->post(route('register'), [
            'name' => 'New Shopper', 'email' => 'new-shopper@example.test',
            'password' => 'local-test-password', 'password_confirmation' => 'local-test-password',
        ])->assertRedirect(route('checkout'));
        $this->assertAuthenticated();
    }

    public function test_guest_cart_adjustments_are_visible_after_returning_to_checkout(): void
    {
        $user = User::factory()->create(['password' => 'local-test-password']);
        $product = Product::factory()->create(['stock_quantity' => 1]);
        $this->get(route('checkout'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'local-test-password'])->assertRedirect(route('checkout'));
        $this->postJson(route('cart.guest.merge'), [
            'token' => (string) Str::uuid(), 'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertOk()->assertJsonPath('cart.quantity', 1);

        $this->get(route('checkout'))->assertOk()->assertSee('Some quantities were adjusted')->assertSee('Review your cart');
    }

    public function test_inactive_and_admin_accounts_cannot_sign_in_to_the_storefront(): void
    {
        foreach (['is_active' => false, 'role_id' => 1] as $column => $value) {
            $user = User::factory()->create(['password' => 'local-test-password', $column => $value]);

            $this->post(route('login'), ['email' => $user->email, 'password' => 'local-test-password'])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_login_and_register_forms_submit_to_the_web_routes(): void
    {
        foreach (['login', 'register'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('action="' . route($page) . '"', false)
                ->assertDontSee('data-auth-form', false);
        }
    }

    public function test_checkout_shows_its_own_cart_and_preserves_legacy_delivery_details(): void
    {
        [$user] = $this->shopper(['name' => 'Linen Shirt', 'sku' => 'LINEN-01', 'price' => '999.00'], 2, address: false);
        $user->forceFill(['delivery_name' => 'Sam Lee', 'phone' => '+91 98765-43210', 'delivery_address' => '12 Beach Road'])->save();
        $this->shopper(['name' => 'Private Cart Item']);

        $this->actingAs($user)->get(route('checkout'))->assertOk()
            ->assertSee('Linen Shirt')->assertSee('LINEN-01')->assertSee('$1,998.00')
            ->assertSee('Sam Lee')->assertSee('+91 98765-43210')->assertSee('12 Beach Road')
            ->assertDontSee('Private Cart Item');
    }

    public function test_empty_cart_cannot_place_an_order(): void
    {
        [$user, , $address] = $this->shopper();
        $user->cart->items()->delete();
        $page = $this->actingAs($user)->get(route('checkout'))->assertOk()->assertSee('Your cart is currently empty.');
        $this->post(route('checkout.store'), $this->orderInput($address, $page))->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_creates_an_order_with_separate_addresses_and_current_catalog_totals(): void
    {
        [$user, $product, $shipping] = $this->shopper(['price' => '12.35', 'stock_quantity' => 5], 2);
        $billing = $user->addresses()->create($this->addressDetails(['address_line_1' => '9 Invoice Lane', 'is_default_billing' => true]));
        config(['checkout.shipping_charge' => '4.79', 'checkout.free_shipping_subtotal' => '100.00']);
        $page = $this->actingAs($user)->get(route('checkout'))->assertOk()->assertSee('$29.49');
        $input = $this->orderInput($shipping, $page, [
            'same_as_shipping' => '0', 'billing_address_id' => $billing->id, 'notes' => 'Ring the bell.',
            'user_id' => User::factory()->create()->id, 'currency' => 'EUR', 'subtotal' => '0.01',
            'discount_amount' => '999.00', 'shipping_amount' => '0.00', 'total_amount' => '0.01', 'payment_status' => 'paid',
        ]);

        $response = $this->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        $order = $user->orders()->sole();
        $response->assertRedirect(route('checkout.confirmation', $order->order_number));
        $this->assertSame('USD', $order->currency);
        $this->assertSame('24.70', $order->subtotal);
        $this->assertSame('0.00', $order->discount_amount);
        $this->assertSame('4.79', $order->shipping_amount);
        $this->assertSame('29.49', $order->total_amount);
        $this->assertSame(Order::CASH_ON_DELIVERY, $order->payment_method);
        $this->assertSame(Order::PAYMENT_PENDING, $order->payment_status);
        $this->assertSame(Order::ORDER_PLACED, $order->order_status);
        $this->assertSame('Ring the bell.', $order->notes);
        $this->assertEquals($shipping->snapshot(), $order->shipping_address_snapshot);
        $this->assertEquals($billing->snapshot(), $order->billing_address_snapshot);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'product_sku' => $product->sku, 'product_price' => '12.35', 'quantity' => 2, 'subtotal' => '24.70',
        ]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame(0, $user->cart->items()->count());
        $this->get(route('checkout.confirmation', $order->order_number))->assertOk()
            ->assertSee($order->order_number)->assertSee('Cash on delivery')->assertSee('Pending')
            ->assertSee('9 Invoice Lane')->assertSee($product->sku)->assertSee('$29.49');
    }

    public function test_same_as_shipping_and_historical_snapshots_survive_changes_and_deletions(): void
    {
        [$user, $product, $shipping] = $this->shopper(['name' => 'Original shirt']);
        $page = $this->actingAs($user)->get(route('checkout'));
        $this->post(route('checkout.store'), $this->orderInput($shipping, $page, ['billing_address_id' => 'ignored']))
            ->assertSessionHasNoErrors();
        $order = $user->orders()->sole();
        $this->assertEquals($shipping->snapshot(), $order->billing_address_snapshot);

        $shipping->update(['address_line_1' => 'New shipping street']);
        $shipping->delete();
        $product->update(['name' => 'Renamed shirt', 'price' => '1.00']);
        $product->delete();

        $this->get(route('checkout.confirmation', $order->order_number))->assertOk()
            ->assertSee('Original shirt')->assertSee('12 Beach Road')->assertDontSee('New shipping street');
        $this->assertNull($order->items()->sole()->product_id);
    }

    public function test_checkout_requires_owned_shipping_and_billing_addresses(): void
    {
        [$user, , $shipping] = $this->shopper();
        [, , $otherAddress] = $this->shopper();
        $page = $this->actingAs($user)->get(route('checkout'))->assertOk();
        $input = $this->orderInput($shipping, $page);
        $this->post(route('checkout.store'), array_replace($input, ['shipping_address_id' => $otherAddress->id]))
            ->assertSessionHasErrors('shipping_address_id');
        $this->post(route('checkout.store'), array_replace($input, ['same_as_shipping' => '0', 'billing_address_id' => $otherAddress->id]))
            ->assertSessionHasErrors('billing_address_id');
        $this->post(route('checkout.store'), array_replace($input, ['same_as_shipping' => '0']))
            ->assertSessionHasErrors('billing_address_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $user->cart->items()->count());
    }

    public function test_fixed_coupon_is_applied_and_removed_with_an_updated_summary(): void
    {
        [$user] = $this->shopper(['price' => '20.00']);
        $this->coupon(['code' => 'TAKE7', 'discount_value' => '7.25']);
        $this->actingAs($user)->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'take7'])
            ->assertRedirect(route('checkout'))->assertSessionHas('coupon_status', 'Coupon applied.');
        $this->get(route('checkout'))->assertSee('TAKE7')->assertSee('$7.25')->assertSee('$17.75');
        $this->post(route('checkout.coupon'), ['coupon_action' => 'remove'])->assertSessionHas('coupon_status', 'Coupon removed.');
        $this->get(route('checkout'))->assertDontSee('TAKE7')->assertSee('$25.00');
    }

    public function test_fixed_coupon_is_capped_at_the_cart_subtotal(): void
    {
        [$user] = $this->shopper(['price' => '10.01']);
        $this->coupon(['code' => 'TAKE50', 'discount_value' => '50.00']);
        $this->actingAs($user)->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'TAKE50'])
            ->assertSessionHasNoErrors();
        $this->get(route('checkout'))->assertViewHas('quote', fn ($quote) => $quote['discount_amount'] === '10.01' && $quote['total_amount'] === '5.00');
    }

    public function test_percentage_coupon_rounds_to_cents_and_applies_a_cap(): void
    {
        [$user, $product] = $this->shopper(['price' => '10.05']);
        $this->coupon(['code' => 'TEN', 'discount_type' => 'percentage', 'discount_value' => '10.00', 'maximum_discount' => '2.00']);
        $this->actingAs($user)->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'TEN'])
            ->assertSessionHasNoErrors();
        $this->get(route('checkout'))->assertViewHas('quote', fn ($quote) => $quote['discount_amount'] === '1.01');
        $product->update(['price' => '30.00']);
        $this->get(route('checkout'))->assertViewHas('quote', fn ($quote) => $quote['discount_amount'] === '2.00');
    }

    public static function invalidCoupons(): array
    {
        return [
            'unknown' => [null, 'This coupon code was not found.'],
            'inactive' => [['is_active' => false], 'This coupon is inactive.'],
            'minimum' => [['minimum_order_amount' => '50.00'], 'This coupon requires a cart subtotal of $50.00.'],
            'expired' => [['expiry_date' => 'yesterday'], 'This coupon has expired.'],
            'future' => [['start_date' => 'tomorrow'], 'This coupon is not available yet.'],
        ];
    }

    #[DataProvider('invalidCoupons')]
    public function test_ineligible_coupon_is_rejected(?array $attributes, string $message): void
    {
        [$user] = $this->shopper(['price' => '20.00']);
        if ($attributes !== null) {
            $this->coupon($attributes);
        }

        $this->actingAs($user)->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'SAVE'])
            ->assertRedirect(route('checkout'))->assertSessionHasErrors(['coupon_code' => $message]);
        $this->get(route('checkout'))->assertSee($message);
        $this->assertDatabaseCount('coupon_usages', 0);
    }

    public function test_shipping_uses_current_cart_subtotal_and_is_free_at_the_threshold(): void
    {
        [$user, $product] = $this->shopper(['price' => '19.99']);
        config(['checkout.shipping_charge' => '6.37', 'checkout.free_shipping_subtotal' => '20.00']);
        $this->actingAs($user)->get(route('checkout'))->assertViewHas('quote', fn ($quote) => $quote['shipping_amount'] === '6.37');
        $product->update(['price' => '20.00']);
        $this->coupon(['discount_value' => '3.00']);
        $this->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'SAVE']);
        $this->get(route('checkout'))->assertSee('Free')->assertSee('$17.00');
    }

    public function test_coupon_usage_is_recorded_once_and_global_and_per_user_limits_are_enforced(): void
    {
        [$user, $product, $address] = $this->shopper();
        [$other, , $otherAddress] = $this->shopper();
        [$third] = $this->shopper();
        $coupon = $this->coupon(['usage_limit' => 2, 'per_user_limit' => 1]);
        $apply = ['coupon_action' => 'apply', 'coupon_code' => 'SAVE'];

        $this->actingAs($user)->post(route('checkout.coupon'), $apply)->assertSessionHasNoErrors();
        $page = $this->get(route('checkout'));
        $orderInput = $this->orderInput($address, $page);
        $response = $this->post(route('checkout.store'), $orderInput)->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $orderInput)->assertRedirect($response->headers->get('Location'));
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => $user->orders()->sole()->id, 'discount_amount' => '2.50',
        ]);
        $user->cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.coupon'), $apply)->assertSessionHasErrors(['coupon_code' => 'You have reached your usage limit for this coupon.']);

        $this->actingAs($other)->post(route('checkout.coupon'), $apply)->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->orderInput($otherAddress, $this->get(route('checkout'))))->assertSessionHasNoErrors();
        $this->actingAs($third)->post(route('checkout.coupon'), $apply)
            ->assertSessionHasErrors(['coupon_code' => 'This coupon has reached its usage limit.']);
        $this->assertDatabaseCount('coupon_usages', 2);
    }

    public function test_coupon_is_revalidated_when_placing_the_order(): void
    {
        [$user, , $address] = $this->shopper();
        $coupon = $this->coupon();
        $this->actingAs($user)->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'SAVE']);
        $input = $this->orderInput($address, $this->get(route('checkout')));
        $coupon->update(['is_active' => false]);

        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('coupon_code');
        $this->get(route('checkout'))->assertSee('This coupon is inactive.');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_usages', 0);
        $this->assertSame(1, $user->cart->items()->count());
    }

    public function test_price_changes_require_the_customer_to_review_the_updated_total(): void
    {
        [$user, $product, $address] = $this->shopper(['price' => '10.00']);
        $page = $this->actingAs($user)->get(route('checkout'));
        $product->update(['price' => '13.15']);

        $this->post(route('checkout.store'), $this->orderInput($address, $page))->assertSessionHasErrors('cart');
        $this->get(route('checkout'))->assertSee('$18.15');
        $this->assertSame(1, $user->cart->items()->count());
        $this->assertDatabaseCount('orders', 0);
    }

    public static function unavailableStock(): array
    {
        return [
            'lower stock' => [['stock_quantity' => 1], []],
            'out of stock' => [['stock_quantity' => 0], []],
            'inactive product' => [['is_active' => false], []],
            'inactive category' => [[], ['is_active' => false]],
        ];
    }

    #[DataProvider('unavailableStock')]
    public function test_unavailable_items_cannot_be_ordered(array $productChanges, array $categoryChanges): void
    {
        [$user, $product, $address] = $this->shopper(['stock_quantity' => 2], 2);
        $page = $this->actingAs($user)->get(route('checkout'));
        $product->update($productChanges);
        $product->category->update($categoryChanges);

        $this->get(route('checkout'))->assertSee('Update your cart');
        $this->post(route('checkout.store'), $this->orderInput($address, $page))->assertSessionHasErrors('cart');
        $this->assertSame($productChanges['stock_quantity'] ?? 2, $product->fresh()->stock_quantity);
        $this->assertSame(1, $user->cart->items()->count());
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_failure_rolls_back_items_inventory_and_cart(): void
    {
        [$user, $product, $address] = $this->shopper(['stock_quantity' => 2]);
        $this->coupon();
        $this->actingAs($user)->post(route('checkout.coupon'), ['coupon_action' => 'apply', 'coupon_code' => 'SAVE']);
        $input = $this->orderInput($address, $this->get(route('checkout')));
        $this->withoutExceptionHandling();
        $event = 'eloquent.creating: ' . CouponUsage::class;
        Event::listen($event, fn () => throw new RuntimeException('Simulated persistence failure'));

        try {
            $this->post(route('checkout.store'), $input);
            $this->fail('Expected the simulated persistence failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated persistence failure', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame(1, $user->cart->items()->count());
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('coupon_usages', 0);
    }

    public function test_duplicate_submission_does_not_create_another_order_or_clear_a_new_cart(): void
    {
        [$user, $product, $address] = $this->shopper(['stock_quantity' => 3]);
        $page = $this->actingAs($user)->get(route('checkout'));
        $input = $this->orderInput($address, $page);
        $confirmation = $this->post(route('checkout.store'), $input)->assertSessionHasNoErrors()->headers->get('Location');
        $user->cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->post(route('checkout.store'), $input)->assertRedirect($confirmation);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame(1, $user->cart->items()->count());
    }

    public function test_confirmation_is_accessible_only_to_the_customer_who_placed_the_order(): void
    {
        [$user, , $address] = $this->shopper();
        $page = $this->actingAs($user)->get(route('checkout'));
        $this->post(route('checkout.store'), $this->orderInput($address, $page))->assertSessionHasNoErrors();
        $url = route('checkout.confirmation', $user->orders()->sole()->order_number);
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->post(route('logout'));
        $this->get($url)->assertRedirect(route('login'));
    }

    private function shopper(array $productAttributes = [], int $quantity = 1, bool $address = true): array
    {
        $user = User::factory()->create();
        $product = Product::factory()->create($productAttributes);
        $user->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return [$user, $product, $address ? $user->addresses()->create($this->addressDetails()) : null];
    }

    private function addressDetails(array $attributes = []): array
    {
        return $attributes + [
            'full_name' => 'Sam Lee', 'phone' => '+91 98765-43210', 'address_line_1' => '12 Beach Road',
            'city' => 'Mumbai', 'state' => 'Maharashtra', 'postal_code' => '400001', 'country' => 'India', 'address_type' => 'home',
        ];
    }

    private function coupon(array $attributes = []): Coupon
    {
        return Coupon::create($attributes + [
            'code' => 'SAVE', 'discount_type' => 'fixed', 'discount_value' => '2.50',
            'start_date' => 'yesterday', 'expiry_date' => 'tomorrow',
        ]);
    }

    private function orderInput(Address $address, TestResponse $page, array $attributes = []): array
    {
        return $attributes + [
            'shipping_address_id' => $address->id, 'same_as_shipping' => '1',
            'quote' => $page->viewData('quote')['fingerprint'], 'submission_token' => $page->viewData('submissionToken'),
        ];
    }
}
