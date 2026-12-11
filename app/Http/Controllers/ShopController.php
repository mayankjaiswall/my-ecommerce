<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ShopController extends Controller
{
    private const SORTS = [
        '' => 'Default',
        'newest' => 'Newest arrivals',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'name_asc' => 'Product Name: A to Z',
    ];

    public function index(Request $request): View
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string'],
        ]);
        abort_if($validator->fails(), 404);

        $categories = Category::where('is_active', true)
            ->with(['tags' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->orderBy('category_name')
            ->get();

        $categorySlug = $request->query('category');
        $tagSlug = $request->query('tag');
        $category = $categorySlug !== null
            ? $categories->first(fn (Category $item) => $item->slug === $categorySlug)
            : null;
        abort_if($categorySlug !== null && ! $category, 404);

        $tagCategories = $category ? collect([$category]) : $categories;
        $tag = $tagSlug !== null
            ? $tagCategories->flatMap(fn (Category $group) => $group->tags)
                ->first(fn (Tag $item) => $item->slug === $tagSlug)
            : null;
        abort_if($tagSlug !== null && ! $tag, 404);

        $search = (string) $request->query('q');
        $sort = (string) $request->query('sort');
        $sort = array_key_exists($sort, self::SORTS) ? $sort : '';

        $query = Product::visibleInStorefront()->with('images')
            ->when($category, fn (Builder $query, Category $selected) => $query->where('category_id', $selected->id))
            ->when($tag, fn (Builder $query, Tag $selected) => $query
                ->where('tag_id', $selected->id)
                ->where('category_id', $selected->category_id));

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("sku LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]));
        }

        match ($sort) {
            'newest' => $query->latest()->orderByDesc('id'),
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'name_asc' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderBy('id'),
        };

        $filters = array_filter([
            'category' => $category?->slug,
            'tag' => $tag?->slug,
            'q' => $search,
            'sort' => $sort,
        ], fn ($value) => $value !== null && $value !== '');

        return view('shop', [
            'categories' => $categories,
            'navCategories' => $categories,
            'selectedCategory' => $category,
            'selectedTag' => $tag,
            'tagCategories' => $tagCategories,
            'sorts' => self::SORTS,
            'filters' => $filters,
            'products' => $query->paginate(12)->appends($filters),
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::visibleInStorefront()
            ->with(['category', 'tag', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('products.show', ['product' => $product]);
    }
}
