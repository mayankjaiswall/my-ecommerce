<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\CartController;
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
});

