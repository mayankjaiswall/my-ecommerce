<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    private const QUANTITY = 'required|integer|min:1|max:4294967295';

    public function __construct(private readonly CartService $carts)
    {
    }

    public function index(): View
    {
        return view('cart');
    }

    public function show(Request $request): JsonResponse
    {
        return $this->response($this->carts->forUser($request->user()));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $input = $request->validate([
            'product_id' => 'required|integer|min:1',
            'quantity' => self::QUANTITY,
        ]);
        $cart = $this->carts->add($request->user(), $input['product_id'], $input['quantity']);

        if (! $request->expectsJson() && ! $request->routeIs('api.*')) {
            return back()->with('cart_status', 'Added to your cart.');
        }

        return $this->response($cart, 'Added to your cart.');
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $input = $request->validate(['quantity' => self::QUANTITY]);

        return $this->response(
            $this->carts->update($request->user(), $id, $input['quantity']),
            'Cart quantity updated.',
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        return $this->response($this->carts->remove($request->user(), $id), 'Item removed from your cart.');
    }

    public function clear(Request $request): JsonResponse
    {
        return $this->response($this->carts->clear($request->user()), 'Cart cleared.');
    }

    public function quote(Request $request): JsonResponse
    {
        abort_if($request->user(), 409, 'You are signed in. Refresh the page to access your saved cart.');
        $input = $request->validate($this->guestRules() + ['validate_product_id' => 'nullable|integer|min:1']);

        return $this->response($this->carts->quote($input['items'], $input['validate_product_id'] ?? null));
    }

    public function merge(Request $request): JsonResponse
    {
        $input = $request->validate($this->guestRules() + ['token' => 'required|uuid']);
        $result = $this->carts->merge($request->user(), strtolower($input['token']), $input['items']);
        $message = $result['adjusted']
            ? 'Guest cart merged. Some quantities were adjusted or items skipped due to availability.'
            : 'Your guest cart has been merged.';

        if ($result['adjusted']) {
            $request->session()->flash('cart_merge_notice', $message);
        }

        return $this->response($result['cart'], $message);
    }

    private function guestRules(): array
    {
        return [
            'items' => 'present|array|max:250',
            'items.*.product_id' => 'required|integer|min:1|distinct',
            'items.*.quantity' => self::QUANTITY,
        ];
    }

    private function response(array $cart, ?string $message = null): JsonResponse
    {
        return response()->json(['success' => true, 'cart' => $cart, 'message' => $message])
            ->header('Cache-Control', 'private, no-store');
    }
}
