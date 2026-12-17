<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function forUser(User $user): array
    {
        return $this->snapshot($user->cart()->first());
    }

    // Called inside checkout's transaction with the cart owner's row already locked.
    public function forOrder(?Cart $cart): array
    {
        $lines = $cart ? $cart->items()->orderBy('id')->lockForUpdate()->get()->keyBy('product_id') : collect();
        $products = Product::query()->whereKey($lines->keys()->all())->orderBy('id')->lockForUpdate()
            ->with(['category' => fn ($query) => $query->orderBy('id')->sharedLock(), 'images'])
            ->get()->filter(fn (Product $product) => $product->isVisibleInStorefront())->keyBy('id');

        return $this->summarize($lines, $products);
    }

    public function quote(array $items, ?int $validateProductId): array
    {
        $lines = collect($items)->keyBy('product_id');
        $products = $this->productsFor($lines->keys());

        if ($validateProductId !== null) {
            $this->validateQuantity(
                $products->get($validateProductId),
                (int) ($lines->get($validateProductId)['quantity'] ?? 0),
            );
        }

        return $this->summarize($lines, $products);
    }

    public function add(User $user, int $productId, int $quantity): array
    {
        return $this->change($user, function (Cart $cart) use ($productId, $quantity) {
            $product = Product::with('category')->lockForUpdate()->find($productId);
            $item = $cart->items()->where('product_id', $productId)->first();
            $total = ($item?->quantity ?? 0) + $quantity;
            $this->validateQuantity($product, $total);

            $cart->items()->updateOrCreate(['product_id' => $productId], ['quantity' => $total]);

            return $this->snapshot($cart);
        });
    }

    public function update(User $user, string $itemId, int $quantity): array
    {
        return $this->change($user, function (Cart $cart) use ($itemId, $quantity) {
            $item = $cart->items()->findOrFail($itemId);
            $product = $item->product()->with('category')->lockForUpdate()->first();
            $this->validateQuantity($product, $quantity);
            $item->update(['quantity' => $quantity]);

            return $this->snapshot($cart);
        });
    }

    public function remove(User $user, string $itemId): array
    {
        return $this->change($user, function (Cart $cart) use ($itemId) {
            $cart->items()->findOrFail($itemId)->delete();

            return $this->snapshot($cart);
        });
    }

    public function clear(User $user): array
    {
        return $this->change($user, function (Cart $cart) {
            $cart->items()->delete();

            return $this->snapshot($cart);
        });
    }

    public function merge(User $user, string $token, array $items): array
    {
        return $this->change($user, function (Cart $cart) use ($token, $items) {
            $inserted = DB::table('cart_guest_merges')->insertOrIgnore([
                'token' => $token,
                'cart_id' => $cart->id,
                'created_at' => now(),
            ]);

            if (! $inserted) {
                return ['cart' => $this->snapshot($cart), 'adjusted' => false];
            }

            $incoming = collect($items)->keyBy('product_id');
            $products = Product::visibleInStorefront()
                ->whereKey($incoming->keys()->all())
                ->orderBy('id')->lockForUpdate()->get();
            $current = $cart->items()->whereIn('product_id', $incoming->keys())->get()->keyBy('product_id');
            $adjusted = $products->count() !== $incoming->count();

            foreach ($products as $product) {
                $existing = $current->get($product->id);
                $requested = ($existing?->quantity ?? 0) + (int) $incoming[$product->id]['quantity'];
                $quantity = min($requested, $product->stock_quantity);
                $adjusted = $adjusted || $quantity !== $requested;

                if ($quantity === 0) {
                    // Keep a saved line visible so the customer can see that it is out of stock.
                    continue;
                }

                $cart->items()->updateOrCreate(['product_id' => $product->id], ['quantity' => $quantity]);
            }

            return ['cart' => $this->snapshot($cart), 'adjusted' => $adjusted];
        });
    }

    private function change(User $user, callable $callback): array
    {
        return DB::transaction(function () use ($user, $callback) {
            // Serialize writes for the customer, including creation of their first cart.
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);
            $cart = $owner->cart()->firstOrCreate();

            return $callback($cart);
        }, 3);
    }

    private function snapshot(?Cart $cart): array
    {
        $lines = $cart ? $cart->items()->orderBy('id')->get()->keyBy('product_id') : collect();

        return $this->summarize($lines, $this->productsFor($lines->keys()));
    }

    private function productsFor(Collection $ids): Collection
    {
        return $ids->isEmpty() ? collect() : Product::visibleInStorefront()->with('images')
            ->whereKey($ids->all())->get()->keyBy('id');
    }

    private function validateQuantity(?Product $product, int $quantity): void
    {
        if (! $product?->isVisibleInStorefront() || $product->stock_quantity === 0) {
            throw ValidationException::withMessages(['quantity' => 'This product is currently unavailable.']);
        }

        if ($quantity < 1 || $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Choose a total quantity between 1 and {$product->stock_quantity} for this product.",
            ]);
        }
    }

    private function summarize(Collection $lines, Collection $products): array
    {
        $items = [];
        $count = 0;
        $subtotal = BigDecimal::of('0.00');
        $discount = BigDecimal::of('0.00');
        $hasStockIssues = false;

        foreach ($lines as $productId => $line) {
            $product = $products->get($productId);
            $quantity = (int) $line['quantity'];
            $available = $product?->stock_quantity ?? 0;
            $status = match (true) {
                $product === null => 'unavailable',
                $available === 0 => 'out_of_stock',
                $quantity > $available => 'limited',
                $quantity < 1 => 'invalid_quantity',
                default => 'available',
            };
            $count += $quantity;
            $hasStockIssues = $hasStockIssues || $status !== 'available';
            $lineSubtotal = null;

            if ($product) {
                $price = BigDecimal::of($product->price);
                $lineSubtotal = $price->multipliedBy($quantity);
                $subtotal = $subtotal->plus($lineSubtotal);
                $compare = BigDecimal::of($product->compare_price ?? $product->price);

                if ($compare->isGreaterThan($price)) {
                    $discount = $discount->plus($compare->minus($price)->multipliedBy($quantity));
                }
            }

            $items[] = [
                'id' => $line['id'] ?? null,
                'product_id' => (int) $productId,
                'name' => $product?->name ?? 'Unavailable product',
                'sku' => $product?->sku,
                'url' => $product ? route('products.show', $product->slug) : null,
                'image_url' => $product?->storefront_image_url,
                'quantity' => $quantity,
                'available_quantity' => $available,
                'status' => $status,
                'unit_price' => $product?->price,
                'subtotal' => $lineSubtotal !== null ? (string) $lineSubtotal : null,
            ];
        }

        return [
            'items' => $items,
            'quantity' => $count,
            'subtotal' => (string) $subtotal,
            'discount' => (string) $discount,
            'estimated_total' => (string) $subtotal,
            'has_stock_issues' => $hasStockIssues,
        ];
    }
}
