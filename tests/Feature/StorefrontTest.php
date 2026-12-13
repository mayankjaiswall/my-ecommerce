<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_shop_show_only_storefront_visible_database_products(): void
    {
        $visible = Product::factory()->create(['name' => 'Visible Wool Coat']);
        $disabled = Product::factory()->create(['name' => 'Disabled Store Product', 'is_active' => false]);
        $hidden = Product::factory()->create([
            'name' => 'Hidden Category Product',
            'category_id' => $this->category('archived', false)->id,
        ]);

        foreach (['home', 'shop'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee($visible->name)->assertSee(route('products.show', $visible->slug))
                ->assertDontSee($disabled->name)->assertDontSee($hidden->name);
        }
    }

    public function test_category_and_tag_filters_are_applied_alone_and_together(): void
    {
        $coats = $this->category('coats');
        $bags = $this->category('bags');
        $winter = $this->tag($coats, 'winter');
        $travel = $this->tag($bags, 'travel');
        $winterCoat = Product::factory()->create(['category_id' => $coats->id, 'tag_id' => $winter->id]);
        $otherCoat = Product::factory()->create(['category_id' => $coats->id]);
        $bag = Product::factory()->create(['category_id' => $bags->id, 'tag_id' => $travel->id]);
        Product::factory()->create(['category_id' => $bags->id, 'tag_id' => $winter->id]);

        $cases = [
            [['category' => 'coats'], [$winterCoat->id, $otherCoat->id]],
            [['tag' => 'winter'], [$winterCoat->id]],
            [['category' => 'coats', 'tag' => 'winter'], [$winterCoat->id]],
            [['category' => 'bags', 'tag' => 'travel'], [$bag->id]],
        ];

        foreach ($cases as [$filters, $ids]) {
            $this->get(route('shop', $filters))->assertOk()
                ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === $ids);
        }
    }

    public function test_invalid_inactive_and_mismatched_filters_return_not_found(): void
    {
        $active = $this->category('coats');
        $archived = $this->category('archived', false);
        $this->tag($active, 'disabled', false);
        $this->tag($archived, 'hidden');
        $other = $this->category('other');
        $this->tag($other, 'other-tag');

        foreach ([
            ['category' => 'missing'],
            ['category' => 'archived'],
            ['tag' => 'disabled'],
            ['tag' => 'hidden'],
            ['category' => 'coats', 'tag' => 'other-tag'],
            ['category' => ['coats']],
        ] as $filters) {
            $this->get(route('shop', $filters))->assertNotFound();
        }
    }

    public function test_search_matches_name_sku_and_description_while_preserving_filters(): void
    {
        $coats = $this->category('coats');
        $tag = $this->tag($coats, 'winter');
        $matching = ['category_id' => $coats->id, 'tag_id' => $tag->id];
        $name = Product::factory()->create($matching + ['name' => 'Wool coat']);
        $sku = Product::factory()->create($matching + ['sku' => 'WOOL-001']);
        $description = Product::factory()->create($matching + ['description' => 'A wool lining']);
        Product::factory()->create($matching + ['name' => 'Wool hidden', 'is_active' => false]);
        Product::factory()->create(['name' => 'Wool other category']);
        Product::factory()->create(['category_id' => $coats->id, 'name' => 'Wool untagged']);

        $this->get(route('shop', ['category' => 'coats', 'tag' => 'winter', 'q' => 'wool']))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$name->id, $sku->id, $description->id]);
        $this->get(route('shop', ['q' => '%']))->assertOk()->assertSee('No products found');
    }

    public function test_sort_options_and_paginated_links_preserve_filters(): void
    {
        $category = $this->category('shoes');
        $tag = $this->tag($category, 'boots');
        $attributes = ['category_id' => $category->id, 'tag_id' => $tag->id];
        $a = Product::factory()->create($attributes + ['name' => 'Oak Boot', 'price' => 30, 'created_at' => '2026-01-01']);
        $b = Product::factory()->create($attributes + ['name' => 'Birch Boot', 'price' => 10, 'created_at' => '2026-01-03']);
        $c = Product::factory()->create($attributes + ['name' => 'Ash Boot', 'price' => 20, 'created_at' => '2026-01-02']);

        foreach ([
            '' => [$a->id, $b->id, $c->id],
            'newest' => [$b->id, $c->id, $a->id],
            'price_asc' => [$b->id, $c->id, $a->id],
            'price_desc' => [$a->id, $c->id, $b->id],
            'name_asc' => [$c->id, $b->id, $a->id],
        ] as $sort => $ids) {
            $this->get(route('shop', compact('sort')))->assertOk()
                ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === $ids);
        }

        Product::factory()->count(10)->create($attributes + ['name' => 'Extra Boot', 'price' => 50]);
        $filters = ['category' => 'shoes', 'tag' => 'boots', 'q' => 'boot', 'sort' => 'price_asc'];
        $firstPage = $this->get(route('shop', $filters))->assertOk()->viewData('products');
        $this->assertCount(12, $firstPage);
        parse_str(parse_url($firstPage->nextPageUrl(), PHP_URL_QUERY), $nextQuery);
        $this->assertEquals($filters + ['page' => '2'], $nextQuery);
        $this->get($firstPage->nextPageUrl())->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 1);
    }

    public function test_product_page_uses_real_catalog_data_and_gallery_order(): void
    {
        $category = $this->category('coats');
        $tag = $this->tag($category, 'winter');
        $product = Product::factory()->create([
            'category_id' => $category->id, 'tag_id' => $tag->id, 'name' => 'Winter Coat',
            'sku' => 'COAT-001', 'image' => 'products/main.jpg', 'description' => 'Wool lining.',
            'price' => '45.00', 'compare_price' => '60.00', 'stock_quantity' => 4,
        ]);
        $product->images()->create(['image' => 'products/gallery/side.jpg', 'sort_order' => 2]);
        $product->images()->create(['image' => 'products/gallery/front.jpg', 'sort_order' => 1]);

        $this->get(route('products.show', $product->slug))->assertOk()
            ->assertSeeInOrder(['products/main.jpg', 'products/gallery/front.jpg', 'products/gallery/side.jpg'])
            ->assertSee('Winter Coat')->assertSee('COAT-001')->assertSee('Wool lining.')
            ->assertSee('$45.00')->assertSee('$60.00')->assertSee('25% off')
            ->assertSee('4 available')->assertSee('data-add-to-cart', false)->assertSee('data-wishlist-id', false);
    }

    public function test_product_page_returns_not_found_for_inactive_products_and_categories(): void
    {
        $inactive = Product::factory()->create(['is_active' => false]);
        $hidden = Product::factory()->create(['category_id' => $this->category('archived', false)->id]);

        foreach ([$inactive->slug, $hidden->slug, 'missing'] as $slug) {
            $this->get(route('products.show', $slug))->assertNotFound();
        }
    }

    private function category(string $slug, bool $isActive = true): Category
    {
        return Category::create(['category_name' => ucfirst($slug), 'slug' => $slug, 'is_active' => $isActive]);
    }

    private function tag(Category $category, string $slug, bool $isActive = true): Tag
    {
        return $category->tags()->create(['name' => ucfirst($slug), 'slug' => $slug, 'is_active' => $isActive]);
    }
}
