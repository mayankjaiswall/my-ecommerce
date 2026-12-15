<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(Request $request, CartService $carts): View
    {
        return view('checkout', [
            'user' => $request->user(),
            'cart' => $carts->forUser($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $details = $request->validate([
            'delivery_name' => ['required', 'string', 'max:255'],
            // 7 to 15 digits, optionally written with +, spaces, dashes or brackets.
            'phone' => ['required', 'string', 'max:25', 'regex:/^\+?(?:[\s().-]*\d){7,15}[\s().-]*$/'],
            'delivery_address' => ['required', 'string', 'max:1000'],
        ], [
            'phone.regex' => 'Enter a valid phone number with 7 to 15 digits.',
        ], [
            'delivery_name' => 'name',
            'phone' => 'phone number',
            'delivery_address' => 'delivery address',
        ]);

        $request->user()->forceFill($details)->save();

        return redirect()->route('checkout')->with('checkout_status', 'Your delivery details have been saved.');
    }
}
