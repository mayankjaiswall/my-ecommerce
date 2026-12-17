<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const COUPON_SESSION = 'checkout.coupon';

    public function __construct(private CartService $carts, private CheckoutService $checkout)
    {
    }

    public function show(Request $request): View
    {
        $user = $request->user();
        $cart = $this->carts->forUser($user);
        $couponCode = $request->session()->get(self::COUPON_SESSION);
        $couponWarning = null;

        try {
            $quote = $this->checkout->quote($user, $cart, $couponCode);
        } catch (ValidationException $exception) {
            $request->session()->forget(self::COUPON_SESSION);
            $couponWarning = $exception->getMessage();
            $quote = $this->checkout->quote($user, $cart, null);
        }

        return view('checkout', [
            'user' => $user,
            'cart' => $cart,
            'addresses' => $user->addresses()->orderBy('id')->get(),
            'quote' => $quote,
            'couponWarning' => $couponWarning,
            'submissionToken' => (string) Str::uuid(),
        ]);
    }

    public function coupon(Request $request): RedirectResponse
    {
        $selection = $request->only(['shipping_address_id', 'billing_address_id', 'same_as_shipping', 'notes']);
        $redirect = redirect()->route('checkout');

        try {
            $input = $request->validate([
                'coupon_action' => ['required', Rule::in(['apply', 'remove'])],
                'coupon_code' => ['exclude_if:coupon_action,remove', 'required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/D'],
            ]);

            if ($input['coupon_action'] === 'remove') {
                $request->session()->forget(self::COUPON_SESSION);

                return $redirect->withInput($selection)->with('coupon_status', 'Coupon removed.');
            }

            $user = $request->user();
            $cart = $this->carts->forUser($user);
            $this->checkout->validateCart($cart);
            $quote = $this->checkout->quote($user, $cart, $input['coupon_code']);
            $request->session()->put(self::COUPON_SESSION, $quote['coupon']->code);
        } catch (ValidationException $exception) {
            return $redirect->withErrors($exception->errors())->withInput($selection + $request->only('coupon_code'));
        }

        return $redirect->withInput($selection)->with('coupon_status', 'Coupon applied.');
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $input = $request->validate([
                'shipping_address_id' => ['required', 'integer', 'min:1'],
                'billing_address_id' => [Rule::excludeIf($request->boolean('same_as_shipping')), 'required', 'integer', 'min:1'],
                'same_as_shipping' => ['required', 'boolean'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'submission_token' => ['required', 'uuid'],
                'quote' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/D'],
            ]);
            $input['same_as_shipping'] = (bool) $input['same_as_shipping'];
            $input['submission_token'] = strtolower($input['submission_token']);
            $order = $this->checkout->placeOrder($request->user(), $input, $request->session()->get(self::COUPON_SESSION));
        } catch (ValidationException $exception) {
            return redirect()->route('checkout')->withErrors($exception->errors())->withInput($request->only([
                'shipping_address_id', 'billing_address_id', 'same_as_shipping', 'notes',
            ]));
        }

        $request->session()->forget(self::COUPON_SESSION);

        return redirect()->route('checkout.confirmation', ['orderNumber' => $order->order_number]);
    }

    public function confirmation(Request $request, string $orderNumber): View
    {
        $order = $request->user()->orders()->where('order_number', $orderNumber)->with('items')->firstOrFail();

        return view('checkout.confirmation', ['order' => $order]);
    }
}
