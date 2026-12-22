@php
  $statusLabels = ['placed' => 'Order placed'];
  $paymentLabels = ['cash_on_delivery' => 'Cash on delivery'];
  $itemCount = $order->items->sum('quantity');
  $names = $order->items->pluck('product_name');
@endphp

<article class="acct-order">
  <div class="acct-order__head">
    <div class="acct-order__id">
      <span class="acct-order__label">Order</span>
      <span class="acct-order__number">#{{ $order->order_number }}</span>
    </div>
    <div class="acct-order__badges">
      <span class="acct-badge acct-badge--success">{{ $statusLabels[$order->order_status] ?? ucfirst(str_replace('_', ' ', $order->order_status)) }}</span>
      <span class="acct-badge">{{ $paymentLabels[$order->payment_method] ?? ucfirst(str_replace('_', ' ', $order->payment_method)) }}</span>
    </div>
  </div>

  <div class="acct-order__body">
    <div class="acct-order__meta">
      <span class="acct-order__label">Placed on</span>
      <span class="acct-order__value">{{ $order->created_at->format('M j, Y') }}</span>
    </div>
    <div class="acct-order__meta">
      <span class="acct-order__label">Items</span>
      <span class="acct-order__value">{{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }}</span>
    </div>
    <div class="acct-order__meta">
      <span class="acct-order__label">Total</span>
      <span class="acct-order__value"><x-storefront.amount :amount="$order->total_amount" :currency="$order->currency" /></span>
    </div>
  </div>

  <div class="acct-order__foot">
    <p class="acct-order__products">
      {{ $names->take(2)->implode(', ') }}@if ($names->count() > 2) <span class="text-secondary">+ {{ $names->count() - 2 }} more</span>@endif
    </p>
    <a href="{{ route('checkout.confirmation', ['orderNumber' => $order->order_number]) }}" class="acct-link">
      View details <i class="fa fa-angle-right" aria-hidden="true"></i>
    </a>
  </div>
</article>
