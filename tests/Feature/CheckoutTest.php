<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_checkout_shows_the_cart_and_saves_delivery_details(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Linen Shirt', 'price' => '999.00']);
        $user->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($user);

        $this->get(route('checkout'))->assertOk()->assertSee('Linen Shirt')->assertSee('$1,998.00');

        $details = ['delivery_name' => 'Sam Lee', 'phone' => '+91 98765-43210', 'delivery_address' => '12 Beach Road'];
        $this->post(route('checkout.store'), $details)->assertRedirect(route('checkout'));
        $this->assertDatabaseHas('users', ['id' => $user->id] + $details);
        $this->get(route('checkout'))->assertSee('12 Beach Road')->assertSee('+91 98765-43210');
    }

    public function test_delivery_details_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('checkout.store'), [])
            ->assertSessionHasErrors(['delivery_name', 'phone', 'delivery_address']);
        $this->post(route('checkout.store'), ['delivery_name' => 'Sam', 'phone' => '12ab', 'delivery_address' => 'Road'])
            ->assertSessionHasErrors('phone');
    }
}
