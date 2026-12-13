<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExistingFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_and_admin_catalog_pages_are_still_available(): void
    {
        $admin = User::factory()->create(['role_id' => 1]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        foreach (['dashboard', 'products.index', 'categories.index', 'tags.index', 'users.index'] as $page) {
            $this->get(route('admin.'.$page))->assertOk();
        }
    }

    public function test_password_reset_still_dispatches_a_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_admin_can_delete_a_product_that_is_in_a_cart(): void
    {
        $product = Product::factory()->create();
        $shopper = User::factory()->create();
        $item = $shopper->cart()->create()->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs(User::factory()->create(['role_id' => 1]));

        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));
        $this->assertModelMissing($product);
        $this->assertModelMissing($item);
    }

    public function test_category_and_tag_apis_still_return_products_and_images(): void
    {
        $product = Product::factory()->create();
        $tag = Tag::create(['category_id' => $product->category_id, 'name' => 'Classic', 'slug' => 'classic']);
        $product->update(['tag_id' => $tag->id]);
        $product->images()->create(['image' => 'products/gallery/classic.jpg', 'sort_order' => 1]);

        $this->getJson('/api/categories')->assertOk()->assertJsonPath('categories.0.slug', $product->category->slug);
        $this->getJson('/api/tags')->assertOk()->assertJsonPath('tags.0.slug', $tag->slug);
        $this->getJson('/api/categories/'.$product->category->slug)->assertOk()
            ->assertJsonPath('category.products.0.id', $product->id)->assertJsonCount(1, 'category.products.0.images');
        $this->getJson('/api/tags/'.$tag->slug)->assertOk()
            ->assertJsonPath('tag.products.0.id', $product->id)->assertJsonCount(1, 'tag.products.0.images');
    }
}
