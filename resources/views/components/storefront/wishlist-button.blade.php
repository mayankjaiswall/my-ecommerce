@props(['product'])

<button type="button" {{ $attributes->class(['js-add-wishlist']) }}
    aria-label="Add to wishlist" aria-pressed="false"
    data-wishlist-id="product-{{ $product->id }}" data-wishlist-title="{{ $product->name }}"
    data-wishlist-price="${{ number_format($product->price, 2) }}"
    data-wishlist-image="{{ $product->storefront_image_url }}"
    data-wishlist-url="{{ route('products.show', $product->slug) }}">
  <svg width="16" height="16" viewBox="0 0 20 20" fill="none" aria-hidden="true">
    <use href="#icon_heart" />
  </svg>
  {{ $slot }}
</button>
