@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section" data-checkout-page
    data-checkout-cart="{{ json_encode(array_map(fn ($item) => [$item['id'], $item['quantity'], $item['unit_price'], $item['status']], $cart['items'])) }}">
    <div class="container py-4 py-md-5">
      <h1 class="section-title text-center mb-4">Checkout</h1>

      <p class="alert alert-info" data-checkout-loading role="status" hidden>Bringing your saved cart into checkout…</p>
      <p class="alert alert-warning" data-checkout-sync-error role="alert" hidden>
        Your guest cart is still saved in this browser. <a href="{{ route('checkout') }}" class="alert-link">Retry checkout</a>.
      </p>
      @if (session('cart_merge_notice'))
        <p class="alert alert-warning" role="status">
          {{ session('cart_merge_notice') }} <a href="{{ route('cart') }}" class="alert-link">Review your cart</a>.
        </p>
      @endif

      @if ($cart['items'] === [])
        <div class="text-center py-5" data-checkout-empty>
          <p class="text-secondary mb-4">Your cart is currently empty.</p>
          <a href="{{ route('shop') }}" class="btn btn-outline-dark">Continue shopping</a>
        </div>
      @else
        @php
          $shipping = session('checkout_address') ?? $addresses->firstWhere('is_default_shipping', true)?->id ?? $addresses->first()?->id;
          $billing = $addresses->firstWhere('is_default_billing', true)?->id;
          $sameAsShipping = (bool) old('same_as_shipping', $billing === null || $shipping === $billing);
          $notes = old('notes');
          $couponCode = old('coupon_code', $quote['coupon']?->code);
        @endphp

        @error('cart')
          <div class="alert alert-warning" role="alert">{{ $message }} <a class="alert-link" href="{{ route('cart') }}">Review your cart</a>.</div>
        @else
          @if ($cart['has_stock_issues'])
            <div class="alert alert-warning" role="alert">
              Some items are unavailable in the quantities you chose. <a class="alert-link" href="{{ route('cart') }}">Update your cart</a> to continue.
            </div>
          @endif
        @enderror
        @if (session('address_status'))
          <div class="alert alert-success" role="status">{{ session('address_status') }}</div>
        @endif
        @foreach (['submission_token', 'quote', 'same_as_shipping'] as $field)
          @error($field)
            <div class="alert alert-warning" role="alert">{{ $message }}</div>
          @enderror
        @endforeach

        <form id="checkout-order" method="POST" action="{{ route('checkout.store') }}">
          @csrf
          <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
          <input type="hidden" name="quote" value="{{ $quote['fingerprint'] }}">
        </form>

        <div class="row g-4 g-xl-5">
          <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
              <h2 class="h4 mb-0">Delivery details</h2>
              <a href="{{ route('addresses.index') }}" class="btn-link default-underline">Manage saved addresses</a>
            </div>
            @if ($addresses->isNotEmpty())
              @include('checkout.address-select', ['kind' => 'shipping', 'selected' => old('shipping_address_id', $shipping)])
              <div class="form-check mb-3">
                <input type="hidden" name="same_as_shipping" value="0" form="checkout-order">
                <input class="form-check-input" type="checkbox" id="same_as_shipping" name="same_as_shipping" value="1"
                  form="checkout-order" @checked($sameAsShipping)>
                <label class="form-check-label" for="same_as_shipping">Use shipping address for billing</label>
              </div>
              @include('checkout.address-select', ['kind' => 'billing', 'selected' => old('billing_address_id', $billing)])

              @foreach ($addresses as $address)
                <template id="checkout-address-{{ $address->id }}">
                  @include('addresses.details', ['details' => $address->snapshot()])
                </template>
              @endforeach
            @else
              <p class="text-secondary">Add a shipping address to continue.</p>
            @endif
            @include('addresses.add', ['inCheckout' => true])

            <label class="form-label" for="checkout-notes">Order notes (optional)</label>
            <textarea class="form-control @error('notes') is-invalid @enderror" id="checkout-notes" name="notes"
              form="checkout-order" rows="3" maxlength="1000">{{ is_string($notes) ? $notes : '' }}</textarea>
            @error('notes')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-lg-5">
            <aside class="storefront-cart-summary p-3 p-lg-4" aria-labelledby="checkout-summary-title">
              <h2 class="h4 mb-3" id="checkout-summary-title">Order summary</h2>
              <ul class="list-unstyled border-bottom mb-3">
                @foreach ($cart['items'] as $item)
                  <li class="d-flex align-items-start gap-2 gap-sm-3 mb-3">
                    @if ($item['image_url'])
                      <img class="rounded" style="object-fit: cover" src="{{ $item['image_url'] }}" width="48" height="60" alt="" loading="lazy">
                    @endif
                    <div class="flex-grow-1 text-break">
                      <div class="fw-semibold">{{ $item['name'] }}</div>
                      @if ($item['sku'])
                        <div class="small text-secondary">SKU {{ $item['sku'] }}</div>
                      @endif
                      <div class="small text-secondary">
                        Qty {{ $item['quantity'] }}
                        @if ($item['unit_price'] !== null)
                          · <x-storefront.amount :amount="$item['unit_price']" /> each
                        @endif
                      </div>
                      @if ($item['status'] !== 'available')
                        <div class="small text-danger">
                          @if ($item['status'] === 'limited')
                            Only {{ $item['available_quantity'] }} available
                          @else
                            {{ $item['status'] === 'invalid_quantity' ? 'Update the item quantity' : 'Currently unavailable' }}
                          @endif
                        </div>
                      @endif
                    </div>
                    <span class="text-nowrap"><x-storefront.amount :amount="$item['subtotal']" /></span>
                  </li>
                @endforeach
              </ul>

              <div class="mb-3">
                <label class="form-label" for="coupon_code">Coupon code</label>
                <div class="input-group">
                  <input form="checkout-order" type="text" id="coupon_code" name="coupon_code" maxlength="50"
                    autocomplete="off" class="form-control @error('coupon_code') is-invalid @enderror"
                    value="{{ is_string($couponCode) ? $couponCode : '' }}">
                  <button form="checkout-order" type="submit" name="coupon_action" value="apply" formaction="{{ route('checkout.coupon') }}"
                    formnovalidate class="btn btn-outline-dark" data-coupon-action>Apply</button>
                </div>
                @error('coupon_code')
                  <p class="text-danger small mt-2 mb-0" role="alert">{{ $message }}</p>
                @enderror
                @if ($couponWarning && ! $errors->has('coupon_code'))
                  <p class="text-danger small mt-2 mb-0" role="alert">{{ $couponWarning }}</p>
                @endif
                @if (session('coupon_status'))
                  <p class="storefront-positive small mt-2 mb-0" role="status">{{ session('coupon_status') }}</p>
                @endif
                @if ($quote['coupon'])
                  <div class="d-flex align-items-center justify-content-between gap-2 mt-2 small">
                    <span>Applied coupon <strong>{{ $quote['coupon']->code }}</strong></span>
                    <button form="checkout-order" type="submit" name="coupon_action" value="remove" formaction="{{ route('checkout.coupon') }}"
                      formnovalidate class="btn btn-link p-0" data-coupon-action>Remove</button>
                  </div>
                @endif
              </div>

              @include('checkout.totals', ['amounts' => $quote])
              <p class="small text-secondary mb-3">Pay on delivery.</p>
              <button form="checkout-order" class="btn btn-dark w-100" type="submit" data-place-order
                @disabled($addresses->isEmpty() || $cart['has_stock_issues'])>Place order</button>
              <a href="{{ route('cart') }}" class="btn-link default-underline d-inline-block mt-3">Edit cart</a>
            </aside>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection

@push('storefront-scripts')
  <script src="{{ asset('assets/js/checkout.js') }}"></script>
@endpush
