<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => fn () => Category::firstOrCreate(
                ['slug' => 'clothing'],
                ['category_name' => 'Clothing', 'is_active' => true],
            )->id,
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'sku' => fake()->unique()->bothify('SKU-####-???'),
            'price' => '12.95',
            'stock_quantity' => 10,
            'is_active' => true,
        ];
    }
}
