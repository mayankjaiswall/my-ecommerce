<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Categories shown across the storefront. "image" is a file in
     * public/assets/images/home/demo3.
     */
    private const CATEGORIES = [
        ['name' => 'Tops', 'image' => 'category_1.png', 'description' => 'Everyday tops, tees and knit vests.'],
        ['name' => 'Pants', 'image' => 'category_2.png', 'description' => 'Joggers, trousers and everyday pants.'],
        ['name' => 'Jackets', 'image' => 'category_3.png', 'description' => 'Lightweight and winter jackets.'],
        ['name' => 'Jeans', 'image' => 'category_4.png', 'description' => 'Denim in every fit.'],
        ['name' => 'Shirts', 'image' => 'category_5.png', 'description' => 'Casual and formal shirts.'],
        ['name' => 'Shoes', 'image' => 'category_6.png', 'description' => 'Boots, sneakers and other footwear.'],
        ['name' => 'Dresses', 'image' => 'category_7.png', 'description' => 'Dresses for day and evening.'],
        ['name' => 'Kids', 'image' => 'category_8.png', 'description' => 'Clothing for kids.'],
        ['name' => 'Blazers', 'image' => 'category_9.jpg', 'description' => 'Tailored and casual blazers.'],
        ['name' => 'Sportswear', 'image' => 'category_10.jpg', 'description' => 'Activewear for training and sport.'],
        ['name' => 'Sweatshirts', 'image' => null, 'description' => 'Sweatshirts and hoodies.'],
        ['name' => 'Bags', 'image' => null, 'description' => 'Handbags, backpacks and totes.'],
        ['name' => 'Accessories', 'image' => null, 'description' => 'Finishing touches for any outfit.'],
    ];

    /**
     * Safe to run repeatedly: existing categories (matched by slug) are left untouched.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            $slug = Str::slug($category['name']);

            Category::firstOrCreate(
                ['slug' => $slug],
                [
                    'category_name' => $category['name'],
                    'description' => $category['description'],
                    'image' => $this->copyImage($category['image'], $slug),
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * Copy a bundled theme image to the public disk, where admin uploads are stored.
     */
    private function copyImage(?string $file, string $slug): ?string
    {
        if ($file === null) {
            return null;
        }

        $source = public_path("assets/images/home/demo3/{$file}");

        if (! File::exists($source)) {
            return null;
        }

        $path = "categories/{$slug}.".File::extension($source);

        // The admin deletes this file when an image is replaced, so it must be a copy.
        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, File::get($source));
        }

        return $path;
    }
}
