<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_quote_add_update_and_remove_items_without_a_database_cart(): void
    {
        $product = Product::factory()->create(['price' => '19.95', 'compare_price' => '25.00']);
        $route = route('cart.guest.quote');
        $items = fn (int $quantity) => [
            'items' => [['product_id' => $product->id, 'quantity' => $quantity, 'price' => '0.01']],
            'validate_product_id' => $product->id,
        ];

        $this->get(route('cart'))->assertOk()->assertSee('data-cart-page', false);
        $this->postJson($route, $items(2))->assertOk()
            ->assertJsonPath('cart.quantity', 2)->assertJsonPath('cart.subtotal', '39.90')
            ->assertJsonPath('cart.discount', '10.10')->assertJsonPath('cart.estimated_total', '39.90');
        $this->postJson($route, $items(1))->assertOk()->assertJsonPath('cart.subtotal', '19.95');
        $this->postJson($route, ['items' => []])->assertOk()->assertJsonPath('cart.quantity', 0);
        $this->assertDatabaseCount('carts', 0);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_guest_quotes_reject_excess_stock_and_flag_existing_rows_when_stock_changes(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $route = route('cart.guest.quote');
        $payload = ['items' => [['product_id' => $product->id, 'quantity' => 6]]];

        $this->postJson($route, $payload + ['validate_product_id' => $product->id])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->postJson($route, $payload)->assertOk()
            ->assertJsonPath('cart.items.0.status', 'limited')->assertJsonPath('cart.items.0.available_quantity', 5);
        $product->update(['stock_quantity' => 0]);
        $this->postJson($route, $payload)->assertOk()->assertJsonPath('cart.items.0.status', 'out_of_stock');

        $product->update(['is_active' => false]);
        $this->postJson($route, $payload)->assertOk()->assertJsonPath('cart.items.0.status', 'unavailable')
            ->assertJsonPath('cart.items.0.sku', null)->assertJsonPath('cart.subtotal', '0.00');
    }

    public function test_signed_in_cart_persists_additions_and_uses_live_prices_for_totals(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => '12.50']);
        $other = Product::factory()->create(['price' => '9.95', 'compare_price' => '15.00']);
        $this->actingAs($user);

        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2, 'price' => '0.01'])
            ->assertOk()->assertJsonPath('cart.items.0.quantity', 3)->assertJsonCount(1, 'cart.items');
        $this->postJson(route('cart.items.store'), ['product_id' => $other->id, 'quantity' => 1])->assertOk();
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseCount('cart_items', 2);

        $product->update(['price' => '13.05']);
        $this->getJson(route('cart.contents'))->assertOk()
            ->assertJsonPath('cart.quantity', 4)->assertJsonPath('cart.items.0.unit_price', '13.05')
            ->assertJsonPath('cart.items.0.subtotal', '39.15')->assertJsonPath('cart.subtotal', '49.10')
            ->assertJsonPath('cart.discount', '5.05')->assertJsonPath('cart.estimated_total', '49.10');
    }

    public function test_signed_in_cart_can_update_remove_and_clear_items(): void
    {
        $this->actingAs(User::factory()->create());
        $first = Product::factory()->create(['price' => '2.15']);
        $second = Product::factory()->create();
        $add = route('cart.items.store');
        $line = $this->postJson($add, ['product_id' => $first->id, 'quantity' => 1])->assertOk()->json('cart.items.0.id');
        $this->postJson($add, ['product_id' => $second->id, 'quantity' => 1])->assertOk();

        $this->putJson(route('cart.items.update', $line), ['quantity' => 4])->assertOk()
            ->assertJsonPath('cart.items.0.quantity', 4)->assertJsonPath('cart.items.0.subtotal', '8.60');
        $this->deleteJson(route('cart.items.destroy', $line))->assertOk()
            ->assertJsonCount(1, 'cart.items')->assertJsonPath('cart.items.0.product_id', $second->id);
        $this->deleteJson(route('cart.clear'))->assertOk()
            ->assertJsonPath('cart.quantity', 0)->assertJsonPath('cart.estimated_total', '0.00');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_signed_in_cart_validates_quantity_stock_and_product_visibility(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $route = route('cart.items.store');

        foreach ([0, 6, 1.5] as $quantity) {
            $this->postJson($route, ['product_id' => $product->id, 'quantity' => $quantity])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $id = $this->postJson($route, ['product_id' => $product->id, 'quantity' => 5])
            ->assertOk()->json('cart.items.0.id');
        $this->postJson($route, ['product_id' => $product->id, 'quantity' => 1])->assertUnprocessable();
        $product->update(['stock_quantity' => 3]);
        $this->putJson(route('cart.items.update', $id), ['quantity' => 4])->assertUnprocessable();
        $this->getJson(route('cart.contents'))->assertJsonPath('cart.items.0.status', 'limited');
        $product->category->update(['is_active' => false]);
        $this->postJson($route, ['product_id' => $product->id, 'quantity' => 1])->assertUnprocessable();
        $this->putJson(route('cart.items.update', $id), ['quantity' => 1])->assertUnprocessable();
    }

    public function test_guest_cart_merges_after_login_and_retry_does_not_add_it_twice(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $other = Product::factory()->create();
        $disabled = Product::factory()->create(['is_active' => false]);
        $user->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => 3]);
        $payload = [
            'token' => (string) Str::uuid(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4],
                ['product_id' => $other->id, 'quantity' => 1],
                ['product_id' => $disabled->id, 'quantity' => 2],
            ],
        ];
        $merge = route('cart.guest.merge');

        $this->postJson($merge, $payload)->assertUnauthorized();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->postJson($merge, $payload)->assertOk()
            ->assertJsonPath('cart.items.0.quantity', 5)->assertJsonPath('cart.items.1.quantity', 1)
            ->assertJsonCount(2, 'cart.items')->assertJsonPath('cart.quantity', 6);
        $this->postJson($merge, ['token' => strtoupper($payload['token'])] + $payload)
            ->assertOk()->assertJsonPath('cart.quantity', 6);

        // A retry must also be harmless after the original merge has been followed by removals.
        $this->deleteJson(route('cart.clear'))->assertOk();
        $this->postJson($merge, $payload)->assertOk()->assertJsonPath('cart.quantity', 0);
        $this->assertDatabaseCount('cart_guest_merges', 1);
    }

    public function test_guest_cart_merges_after_registration(): void
    {
        $product = Product::factory()->create();
        $this->post(route('register'), [
            'name' => 'New Shopper', 'email' => 'new-shopper@example.test',
            'password' => 'local-test-password', 'password_confirmation' => 'local-test-password',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->postJson(route('cart.guest.merge'), [
            'token' => (string) Str::uuid(),
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertOk()->assertJsonPath('cart.quantity', 2);
    }

    public function test_api_requires_a_token_and_scopes_cart_items_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = Product::factory()->create();
        $item = $owner->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => 2]);

        $this->getJson(route('api.cart.show'))->assertUnauthorized();
        $this->withToken($other->createToken('test-cart')->plainTextToken);
        $this->getJson(route('api.cart.show'))->assertOk()->assertJsonPath('cart.quantity', 0);
        $this->putJson(route('api.cart.items.update', $item), ['quantity' => 1])->assertNotFound();
        $this->deleteJson(route('api.cart.items.destroy', $item))->assertNotFound();
        $this->deleteJson(route('api.cart.clear'))->assertOk()->assertJsonPath('cart.quantity', 0);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);

        $this->postJson(route('api.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertOk()->assertJsonPath('cart.quantity', 1);
    }

    public function test_session_cart_cannot_update_or_remove_another_customer_item(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create();
        $item = $owner->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs(User::factory()->create());

        $this->putJson(route('cart.items.update', $item), ['quantity' => 1])->assertNotFound();
        $this->deleteJson(route('cart.items.destroy', $item))->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);
    }
}
