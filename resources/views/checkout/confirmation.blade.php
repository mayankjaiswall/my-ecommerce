@extends('layouts.app')

@section('title', 'Order confirmation')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section">
    <div class="container py-4 py-md-5">
      <h1 class="section-title mb-2">Thank you for your order</h1>
      <p class="mb-4 text-break">Order <strong>{{ $order->order_number }}</strong> placed on {{ $order->created_at->format('F j, Y') }}.</p>

      <div class="row g-4">
        <div class="col-lg-7">
          <dl class="row border rounded m-0 p-3 mb-4">
            <dt class="col-sm-5">Order status</dt>
            <dd class="col-sm-7">{{ ucfirst($order->order_status) }}</dd>
            <dt class="col-sm-5">Payment method</dt>
            <dd class="col-sm-7">{{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</dd>
            <dt class="col-sm-5">Payment status</dt>
            <dd class="col-sm-7 mb-0">{{ ucfirst($order->payment_status) }}</dd>
          </dl>
          <div class="row g-3 mb-4">
            @foreach (['Shipping address' => $order->shipping_address_snapshot, 'Billing address' => $order->billing_address_snapshot] as $label => $details)
              <div class="col-sm-6">
                <section class="h-100 border rounded p-3">
                  <h2 class="h6">{{ $label }}</h2>
                  @include('addresses.details', ['details' => $details])
                </section>
              </div>
            @endforeach
          </div>
        </div>

        <div class="col-lg-5">
          <section class="storefront-cart-summary p-3 p-lg-4">
            <h2 class="h4 mb-3">Products ordered</h2>
            <ul class="list-unstyled mb-3">
              @foreach ($order->items as $item)
                <li class="d-flex justify-content-between gap-3 mb-3">
                  <div class="text-break">
                    <span class="fw-semibold">{{ $item->product_name }}</span>
                    <div class="small text-secondary">SKU {{ $item->product_sku }} · Qty {{ $item->quantity }} · <x-storefront.amount :amount="$item->product_price" :currency="$order->currency" /> each</div>
                  </div>
                  <span class="text-nowrap"><x-storefront.amount :amount="$item->subtotal" :currency="$order->currency" /></span>
                </li>
              @endforeach
            </ul>
            @if ($order->coupon_code)
              <p class="small">Coupon <strong>{{ $order->coupon_code }}</strong></p>
            @endif
            @include('checkout.totals', ['amounts' => $order])
          </section>
        </div>
      </div>

      <a href="{{ route('shop') }}" class="btn btn-dark mt-4">Continue shopping</a>
    </div>
  </main>
@endsection
