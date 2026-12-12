@props(['product'])

<article class="product-card product-card_style3 storefront-product-card h-100">
  <div class="pc__img-wrapper position-relative">
    <a href="{{ route('products.show', $product->slug) }}" class="storefront-product-media" aria-label="{{ $product->name }}">
      @if ($product->storefront_image_url)
        <img loading="lazy" src="{{ $product->storefront_image_url }}" width="330" height="400"
          alt="{{ $product->name }}" class="pc__img">
      @else
        <span class="storefront-image-empty">Image unavailable</span>
      @endif
    </a>
    <x-storefront.wishlist-button :product="$product" class="wishlist-toggle-btn" />
  </div>
  <div class="pc__info d-flex flex-column flex-grow-1">
    <h3 class="pc__title h6 mb-1"><a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a></h3>
    <x-storefront.price :product="$product" class="mb-1" />
    @if ($product->stock_quantity)
      <p class="small {{ $product->stock_status === 'low_stock' ? 'text-secondary' : 'storefront-positive' }} mb-2">
        {{ $product->stock_status === 'low_stock' ? 'Low stock' : 'In stock' }}
      </p>
      <form action="{{ route('cart.items.store') }}" method="POST" data-add-to-cart class="mt-auto">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="quantity" value="1">
        <button type="submit" class="btn btn-outline-dark btn-sm">Add to cart</button>
      </form>
    @else
      <p class="small text-secondary mb-0">Out of stock</p>
    @endif
  </div>
</article>
