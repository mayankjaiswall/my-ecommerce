<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\CartController;
use App\Http\Middleware\EnsureCustomer;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

//User Login Route
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('/auth/social/{provider}', [SocialAuthController::class, 'login'])
    ->whereIn('provider', ['google', 'facebook'])
    ->middleware('throttle:6,1');

//Password reset (public)
Route::post('/password/forgot', [PasswordController::class, 'forgot'])->middleware('throttle:6,1');
Route::post('/password/reset', [PasswordController::class, 'reset'])->middleware('throttle:6,1');

//Contact form (public)
Route::post('/contact', [ContactController::class, 'submit'])->middleware('throttle:6,1');

//Guest cart pricing (public): items held on the device are priced and stock-checked here
Route::post('/cart/guest/quote', [CartController::class, 'quote'])->name('api.cart.guest.quote');

//Categories API Routes
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

//Products API Routes
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);

//Tags API Routes
Route::get('/tags', [TagController::class, 'index']);
Route::get('/tags/{slug}', [TagController::class, 'show']);

//Users API Route 
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::get('/cart', [CartController::class, 'show'])->name('api.cart.show');
    Route::post('/cart/items', [CartController::class, 'store'])->name('api.cart.items.store');
    Route::put('/cart/items/{id}', [CartController::class, 'update'])->whereNumber('id')->name('api.cart.items.update');
    Route::delete('/cart/items/{id}', [CartController::class, 'destroy'])->whereNumber('id')->name('api.cart.items.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('api.cart.clear');
    Route::post('/cart/guest/merge', [CartController::class, 'merge'])->name('api.cart.guest.merge');

    //Account dashboard + profile photo
    Route::get('/account', [AccountController::class, 'show'])->name('api.account.show');
    Route::post('/account/avatar', [AccountController::class, 'updateAvatar'])->name('api.account.avatar.update');
    Route::delete('/account/avatar', [AccountController::class, 'destroyAvatar'])->name('api.account.avatar.destroy');

    //Customer-only: addresses, checkout and orders
    Route::middleware(EnsureCustomer::class)->group(function () {
        Route::apiResource('addresses', AddressController::class)
            ->where(['address' => '[0-9]+'])->names('api.addresses');

        Route::get('/checkout', [CheckoutController::class, 'show'])->name('api.checkout.show');
        Route::post('/checkout/coupon', [CheckoutController::class, 'coupon'])->name('api.checkout.coupon');

        Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
        Route::post('/orders', [CheckoutController::class, 'placeOrder'])->name('api.orders.store');
        Route::get('/orders/{orderNumber}', [OrderController::class, 'show'])
            ->where('orderNumber', '[0-9A-Za-z]{26}')->name('api.orders.show');
    });
});

