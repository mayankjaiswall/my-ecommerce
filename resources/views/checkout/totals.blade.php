<dl class="border-top pt-3 mb-3">
  <div class="d-flex justify-content-between gap-2 mb-2">
    <dt class="fw-normal">Subtotal</dt>
    <dd class="mb-0"><x-storefront.amount :amount="$amounts['subtotal']" :currency="$amounts['currency']" /></dd>
  </div>
  <div class="d-flex justify-content-between gap-2 mb-2">
    <dt class="fw-normal">Coupon discount</dt>
    <dd class="mb-0 storefront-positive">@if ($amounts['discount_amount'] !== '0.00')−@endif<x-storefront.amount :amount="$amounts['discount_amount']" :currency="$amounts['currency']" /></dd>
  </div>
  <div class="d-flex justify-content-between gap-2 mb-2">
    <dt class="fw-normal">Shipping</dt>
    <dd class="mb-0">
      @if ($amounts['shipping_amount'] === '0.00')
        <span class="storefront-positive">Free</span>
      @else
        <x-storefront.amount :amount="$amounts['shipping_amount']" :currency="$amounts['currency']" />
      @endif
    </dd>
  </div>
  <div class="d-flex justify-content-between gap-2 border-top pt-3">
    <dt>Total payable</dt>
    <dd class="mb-0 fw-semibold"><x-storefront.amount :amount="$amounts['total_amount']" :currency="$amounts['currency']" /> {{ $amounts['currency'] }}</dd>
  </div>
</dl>
