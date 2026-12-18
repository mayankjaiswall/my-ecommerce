<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_and_disable_a_coupon(): void
    {
        $admin = User::factory()->create(['role_id' => 1]);
        $this->actingAs($admin)->get(route('admin.coupons.create'))->assertOk();
        $this->post(route('admin.coupons.store'), $this->details())->assertRedirect(route('admin.coupons.index'));
        $coupon = Coupon::sole();

        $this->assertSame('WINTER10', $coupon->code);
        $this->assertTrue($coupon->is_active);
        $this->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('WINTER10');
        $this->put(route('admin.coupons.update', $coupon), array_replace($this->details(), ['is_active' => '0']))
            ->assertRedirect(route('admin.coupons.index'));
        $this->get(route('admin.coupons.index'))->assertOk()->assertSee('WINTER10')->assertSee('Disabled');
        $this->assertFalse($coupon->fresh()->is_active);
    }

    public function test_admin_coupon_validation_and_authorization(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->post(route('admin.coupons.store'), $this->details())->assertForbidden();
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $this->post(route('admin.coupons.store'), array_replace($this->details(), [
            'discount_value' => '100.01', 'expiry_date' => today()->subDay()->toDateString(),
        ]))->assertSessionHasErrors(['discount_value', 'expiry_date']);
        $this->post(route('admin.coupons.store'), $this->details())->assertSessionHasNoErrors();
        $this->post(route('admin.coupons.store'), array_replace($this->details(), ['code' => 'WiNtEr10']))->assertSessionHasErrors('code');
        $this->assertDatabaseCount('coupons', 1);
    }

    private function details(): array
    {
        return [
            'code' => 'winter10', 'discount_type' => 'percentage', 'discount_value' => '10.00',
            'minimum_order_amount' => '25.00', 'maximum_discount' => '15.00', 'per_user_limit' => '1',
            'start_date' => today()->toDateString(), 'expiry_date' => today()->addMonth()->toDateString(), 'is_active' => '1',
        ];
    }
}
