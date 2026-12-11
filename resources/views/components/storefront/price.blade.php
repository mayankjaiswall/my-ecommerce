@props(['product'])

<div {{ $attributes->class(['product-card__price d-flex flex-wrap align-items-center gap-2']) }}>
  @if ($product->discount_percent !== null)
    <del class="money price-old">${{ number_format($product->compare_price, 2) }}</del>
  @endif
  <span class="money price">${{ number_format($product->price, 2) }}</span>
  @if ($product->discount_percent !== null)
    <span class="storefront-sale">{{ $product->discount_percent ? $product->discount_percent . '% off' : 'On sale' }}</span>
  @endif
</div>
