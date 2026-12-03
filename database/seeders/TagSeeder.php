<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    /**
     * Tag names grouped by category slug.
     */
    private const TAGS = [
        'tops' => ['T-Shirts', 'Vests', 'Crop Tops', 'Blouses'],
        'pants' => ['Joggers', 'Trousers', 'Cargo', 'Shorts'],
        'jackets' => ['Puffer', 'Leather', 'Denim', 'Bomber'],
        'jeans' => ['Skinny', 'Slim Fit', 'Straight', 'Ripped'],
        'shirts' => ['Casual', 'Formal', 'Short Sleeve', 'Long Sleeve'],
        'shoes' => ['Boots', 'Sneakers', 'Heels', 'Sandals'],
        'dresses' => ['Mini', 'Midi', 'Maxi', 'Party'],
        'kids' => ['Boys', 'Girls', 'Baby'],
        'blazers' => ['Formal', 'Casual', 'Oversized'],
        'sportswear' => ['Gym', 'Running', 'Yoga'],
        'sweatshirts' => ['Hoodies', 'Crew Neck', 'Zip Up'],
        'bags' => ['Handbags', 'Backpacks', 'Totes'],
        'accessories' => ['Belts', 'Caps', 'Scarves', 'Sunglasses'],
    ];

    /**
     * Safe to run repeatedly: existing tags (matched by slug) are left untouched.
     * Requires CategorySeeder to have run first.
     */
    public function run(): void
    {
        $categoryIds = Category::whereIn('slug', array_keys(self::TAGS))->pluck('id', 'slug');

        foreach (self::TAGS as $categorySlug => $names) {
            if (! $categoryIds->has($categorySlug)) {
                $this->command?->warn("Skipped tags for missing category: {$categorySlug}");

                continue;
            }

            foreach ($names as $name) {
                // Tag slugs are unique across all categories, hence the prefix.
                Tag::firstOrCreate(
                    ['slug' => $categorySlug.'-'.Str::slug($name)],
                    [
                        'category_id' => $categoryIds[$categorySlug],
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
