<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_an_address_without_leaving_checkout(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $user->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($user)->get(route('checkout'))->assertSee('Add a new address');

        $this->post(route('addresses.store'), $this->details() + [
            'address_context' => 'checkout', 'user_id' => User::factory()->create()->id,
            'is_default_shipping' => '1',
        ])->assertRedirect(route('checkout'));

        $address = $user->addresses()->sole();
        $this->assertTrue($address->is_default_shipping);
        $this->get(route('checkout'))->assertSee('Address added.')->assertSee('21 Market Road')
            ->assertSee('value="' . $address->id . '" selected', false);
    }

    public function test_customer_can_update_delete_and_set_each_default_address(): void
    {
        $user = User::factory()->create();
        $first = $user->addresses()->create($this->details() + ['is_default_shipping' => true]);
        $second = $user->addresses()->create(array_replace($this->details(), ['address_line_1' => '10 Office Street']));
        $this->actingAs($user)->get(route('addresses.edit', $second))->assertOk()->assertSee('10 Office Street');

        $updated = array_replace($this->details(), ['address_line_1' => '15 Office Street', 'is_default_billing' => '1']);
        $this->put(route('addresses.update', $second), $updated)->assertRedirect(route('addresses.index'));
        $this->assertTrue($first->fresh()->is_default_shipping);
        $this->assertTrue($second->fresh()->is_default_billing);

        $this->put(route('addresses.update', $second), $updated + ['is_default_shipping' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($first->fresh()->is_default_shipping);
        $this->assertTrue($second->fresh()->is_default_shipping);
        $this->assertTrue($second->fresh()->is_default_billing);
        $this->get(route('addresses.index'))->assertSee('15 Office Street')->assertSee('Default shipping and billing');

        $this->delete(route('addresses.destroy', $second))->assertRedirect(route('addresses.index'));
        $this->assertDatabaseMissing('addresses', ['id' => $second->id]);
    }

    public function test_customers_cannot_read_change_or_delete_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $address = $owner->addresses()->create($this->details());

        $this->actingAs(User::factory()->create())->get(route('addresses.index'))->assertOk()->assertDontSee('21 Market Road');
        $this->get(route('addresses.edit', $address))->assertNotFound();
        $this->put(route('addresses.update', $address), $this->details())->assertNotFound();
        $this->delete(route('addresses.destroy', $address))->assertNotFound();
        $this->assertDatabaseHas('addresses', ['id' => $address->id, 'user_id' => $owner->id]);
    }

    public function test_guests_and_inactive_customers_cannot_access_address_management(): void
    {
        $this->get(route('addresses.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_active' => false]))->get(route('addresses.index'))->assertForbidden();
    }

    public function test_address_fields_are_validated_and_errors_are_rendered(): void
    {
        $this->actingAs(User::factory()->create());
        $this->from(route('addresses.index'))->post(route('addresses.store'), ['phone' => '12ab', 'address_type' => 'unknown'])
            ->assertSessionHasErrorsIn('address', ['full_name', 'phone', 'address_line_1', 'city', 'state', 'country', 'postal_code', 'address_type']);
        $this->get(route('addresses.index'))->assertOk()->assertSee('Enter a phone number with 7 to 15 digits.');
        $this->assertDatabaseCount('addresses', 0);
    }

    private function details(): array
    {
        return [
            'full_name' => 'Sana Shah', 'phone' => '+91 98765-43210', 'alternate_phone' => '+91 99999 99999',
            'address_line_1' => '21 Market Road', 'address_line_2' => 'Floor 2', 'city' => 'Mumbai',
            'state' => 'Maharashtra', 'postal_code' => '400001', 'country' => 'India', 'address_type' => 'home',
        ];
    }
}
