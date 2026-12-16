@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section" data-checkout-page>
    <div class="container py-4 py-md-5">
      <h1 class="section-title text-center mb-4">Checkout</h1>

      @if (empty($cart['items']))
        {{-- Stays hidden until cart.js has moved any guest cart into this account. --}}
        <div data-checkout-empty class="text-center py-5" hidden>
          <p class="text-secondary mb-4">Your cart is currently empty.</p>
          <a href="{{ route('shop') }}" class="btn btn-outline-dark">Continue shopping</a>
        </div>
      @else
        <div class="row g-4 g-xl-5">
          <div class="col-lg-7">
            <h2 class="h4 mb-3">Delivery details</h2>

            @if (session('checkout_status'))
              <div class="alert alert-success" role="status">{{ session('checkout_status') }} Online ordering is not available yet.</div>
            @endif

            <form method="POST" action="{{ route('checkout.store') }}">
              @csrf
              <div class="mb-3">
                <label for="delivery_name" class="form-label">Full name</label>
                <input type="text" id="delivery_name" name="delivery_name" maxlength="255" required autocomplete="name"
                  class="form-control @error('delivery_name') is-invalid @enderror"
                  value="{{ old('delivery_name', $user->delivery_name ?? $user->name) }}">
                @error('delivery_name')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-3">
                <label for="phone" class="form-label">Phone number</label>
                <input type="tel" id="phone" name="phone" maxlength="25" required autocomplete="tel"
                  class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}">
                @error('phone')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-4">
                <label for="delivery_address" class="form-label">Delivery address</label>
                <textarea id="delivery_address" name="delivery_address" rows="4" maxlength="1000" required autocomplete="street-address"
                  class="form-control @error('delivery_address') is-invalid @enderror"
                  placeholder="House number, street, city, state and postal code">{{ old('delivery_address', $user->delivery_address) }}</textarea>
                @error('delivery_address')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <button type="submit" class="btn btn-dark text-uppercase fw-medium px-5 py-3">Save delivery details</button>
            </form>
          </div>

          <div class="col-lg-5">
            <aside class="storefront-cart-summary p-3 p-lg-4" aria-label="Order summary">
              <h2 class="h4 mb-3">Order summary</h2>

              @if ($cart['has_stock_issues'])
                <div class="alert alert-warning small" role="alert">
                  Some items are no longer available in the quantity you chose.
                  <a href="{{ route('cart') }}" class="alert-link">Review your cart</a>.
                </div>
              @endif

              <ul class="list-unstyled border-bottom mb-3">
                @foreach ($cart['items'] as $item)
                  <li class="d-flex justify-content-between gap-3 mb-2">
                    <span>{{ $item['name'] }} <span class="text-secondary">× {{ $item['quantity'] }}</span></span>
                    <span>{{ $item['subtotal'] === null ? '—' : '$' . number_format($item['subtotal'], 2) }}</span>
                  </li>
                @endforeach
              </ul>

              <dl class="mb-3">
                @if ($cart['discount'] !== '0.00')
                  <div class="d-flex justify-content-between gap-2 mb-2">
                    <dt class="fw-normal storefront-positive">Savings included</dt>
                    <dd class="mb-0 storefront-positive">${{ number_format($cart['discount'], 2) }}</dd>
                  </div>
                @endif
                <div class="d-flex justify-content-between gap-2">
                  <dt>Estimated total</dt>
                  <dd class="mb-0 fw-semibold">${{ number_format($cart['estimated_total'], 2) }}</dd>
                </div>
              </dl>

              <p class="small text-secondary mb-2">Shipping and taxes are excluded.</p>
              <a href="{{ route('cart') }}" class="btn-link default-underline">Edit cart</a>
            </aside>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection
