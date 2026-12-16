@extends('layouts.app')

@section('title', 'Your Cart')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section" data-cart-page>
    <div class="container py-4 py-md-5">
      <h1 class="section-title text-center mb-4">Your Cart</h1>
      <noscript><p class="alert alert-info">Enable JavaScript to view and update your cart.</p></noscript>
      <p data-cart-loading role="status" class="text-center text-secondary" hidden>Loading your cart…</p>
      <div data-cart-error class="alert alert-danger" role="alert" hidden></div>

      <div data-cart-empty class="text-center py-5" hidden>
        <svg width="60" height="60" viewBox="0 0 20 20" fill="none" aria-hidden="true" class="mb-4 text-secondary">
          <use href="#icon_cart" />
        </svg>
        <p class="text-secondary mb-4">Your cart is currently empty.</p>
        <a href="{{ route('shop') }}" class="btn btn-outline-dark">Continue shopping</a>
      </div>

      <div data-cart-filled class="row g-4 g-xl-5" hidden>
        <div class="col-lg-8">
          <ul data-cart-list class="list-unstyled mb-3 border-top"></ul>
          <button type="button" data-cart-clear class="btn btn-outline-dark btn-sm">Clear cart</button>
        </div>
        <div class="col-lg-4">
          <aside class="storefront-cart-summary p-3 p-lg-4" aria-label="Cart summary">
            <h2 class="h4 mb-3">Order summary</h2>
            <dl class="mb-0">
              <div class="d-flex justify-content-between gap-2 mb-2">
                <dt class="fw-normal">Subtotal</dt>
                <dd class="mb-0" data-cart-subtotal></dd>
              </div>
              <div class="d-flex justify-content-between gap-2 mb-2" data-cart-discount-row hidden>
                <dt class="fw-normal storefront-positive">Savings included</dt>
                <dd class="mb-0 storefront-positive" data-cart-discount></dd>
              </div>
              <div class="d-flex justify-content-between gap-2 border-top pt-3 mt-3">
                <dt>Estimated total</dt>
                <dd class="mb-0 fw-semibold" data-cart-total></dd>
              </div>
            </dl>
            <p class="small text-secondary mt-3 mb-0">Shipping and taxes are excluded.</p>
            <p class="small text-secondary mb-0">Items in your cart are subject to stock availability.</p>
            <a href="{{ route('checkout') }}" class="btn btn-dark w-100 text-uppercase fw-medium py-3 mt-3">Proceed to checkout</a>
            @guest
              <p class="small text-secondary text-center mt-2 mb-0">You will be asked to log in or create an account. Your cart is kept.</p>
            @endguest
          </aside>
        </div>
      </div>
    </div>

    <template data-cart-template>
      <li class="storefront-cart-line border-bottom py-3" data-cart-line>
        <div class="storefront-cart-image">
          <img data-cart-image alt="" loading="lazy" hidden>
          <span data-cart-image-empty class="storefront-image-empty">Image unavailable</span>
        </div>
        <div>
          <h2 class="h6 mb-1">
            <a data-cart-name-link hidden></a>
            <span data-cart-name></span>
          </h2>
          <p data-cart-sku class="small text-secondary mb-1"></p>
          <p data-cart-unit-price class="small mb-1"></p>
          <p data-cart-line-status class="small text-danger mb-1" hidden></p>
          <button type="button" data-cart-remove class="btn btn-link btn-sm p-0">Remove</button>
        </div>
        <form data-cart-quantity-form class="storefront-cart-quantity">
          <div class="storefront-quantity" data-quantity-control>
            <button type="button" data-quantity-step="-1" aria-label="Decrease quantity">−</button>
            <input type="number" name="quantity" min="1" step="1" inputmode="numeric" aria-label="Quantity" required>
            <button type="button" data-quantity-step="1" aria-label="Increase quantity">+</button>
          </div>
          <button type="submit" class="btn btn-link btn-sm px-0">Update</button>
        </form>
        <span data-cart-unavailable-quantity class="small storefront-cart-quantity" hidden></span>
        <div data-cart-line-subtotal class="fw-medium storefront-cart-subtotal"></div>
      </li>
    </template>
  </main>
@endsection
