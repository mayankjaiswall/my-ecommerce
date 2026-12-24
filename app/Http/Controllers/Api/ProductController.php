<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private const SORTS = ['newest', 'price_asc', 'price_desc', 'name_asc'];

    /**
     * Paginated product list with search, filters and sorting.
     *
     * Query params: q, category (slug), tag (slug), min_price, max_price,
     * in_stock (bool), on_sale (bool), sort, per_page (1-50), page.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'in_stock' => ['nullable', 'boolean'],
            'on_sale' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Product::visibleInStorefront()
            ->with(['category', 'tag', 'images']);

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }

        if (! empty($filters['tag'])) {
            $query->whereHas('tag', fn (Builder $tag) => $tag
                ->where('slug', $filters['tag'])
                ->where('is_active', true));
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock_quantity', '>', 0);
        }

        if ($request->boolean('on_sale')) {
            $query->whereColumn('compare_price', '>', 'price');
        }

        if (($search = $filters['q'] ?? '') !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $match) => $match
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("sku LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]));
        }

        match ($filters['sort'] ?? null) {
            'newest' => $query->latest()->orderByDesc('id'),
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'name_asc' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderBy('id'),
        };

        $products = $query->paginate($filters['per_page'] ?? 12)->withQueryString();

        return response()->json([
            'success' => true,
            'products' => $products->getCollection()->map(fn (Product $product) => $this->productData($product))->values(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'has_more' => $products->hasMorePages(),
            ],
        ]);
    }

    /**
     * Single product by slug, with related products from the same category.
     */
    public function show(string $slug): JsonResponse
    {
        $product = Product::visibleInStorefront()
            ->with(['category', 'tag', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::visibleInStorefront()
            ->with(['category', 'tag', 'images'])
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderBy('id')
            ->limit(8)
            ->get()
            ->map(fn (Product $item) => $this->productData($item))
            ->values();

        return response()->json([
            'success' => true,
            'product' => $this->productData($product),
            'related_products' => $related,
        ]);
    }

    private function productData(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'description' => $product->description,
            'price' => $product->price,
            'compare_price' => $product->compare_price,
            'discount_percent' => $product->discount_percent,
            'stock_quantity' => $product->stock_quantity,
            'stock_status' => $product->stock_status,
            'image_url' => $product->storefront_image_url,
            'images' => $product->images->map(fn ($image) => [
                'id' => $image->id,
                'image_url' => $image->image_url,
            ])->values(),
            'category' => $product->category ? [
                'id' => $product->category->id,
                'category_name' => $product->category->category_name,
                'slug' => $product->category->slug,
            ] : null,
            'tag' => $product->tag && $product->tag->is_active ? [
                'id' => $product->tag->id,
                'name' => $product->tag->name,
                'slug' => $product->tag->slug,
            ] : null,
        ];
    }
}
