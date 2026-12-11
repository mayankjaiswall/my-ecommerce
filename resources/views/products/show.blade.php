@extends('layouts.app')

@section('title', $product->name)

@section('content')
  @php
    $images = collect([$product->image_url])->concat($product->images->pluck('image_url'))->filter()->unique()->values();
    $tag = $product->tag;
  @endphp
  <main class="container mw-1620 bg-white border-radius-10 storefront-section">
    <div class="container py-4 py-md-5">
      <nav class="d-flex flex-wrap gap-2 small mb-4" aria-label="Breadcrumb">
        <a href="{{ route('shop') }}" class="default-underline">Shop</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="default-underline">
          {{ $product->category->category_name }}
        </a>
      </nav>
      <div class="row g-4 g-lg-5">
        <div class="col-md-6" data-product-gallery>
          @if ($images->isNotEmpty())
            <a href="{{ $images->first() }}" class="storefront-detail-media" data-gallery-view
                aria-label="View full-size product image">
              <img src="{{ $images->first() }}" data-gallery-image alt="{{ $product->name }}">
            </a>
            @if ($images->count() > 1)
              <div class="d-flex flex-wrap gap-2 mt-3" aria-label="Product images">
                @foreach ($images as $image)
                  <a href="{{ $image }}" class="storefront-gallery-thumb" data-gallery-thumb
                      aria-label="Show image {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif>
                    <img src="{{ $image }}" alt="" loading="lazy">
                  </a>
                @endforeach
              </div>
            @endif
            <dialog class="storefront-gallery-dialog" aria-label="Full-size product image" data-gallery-dialog>
              <form method="dialog"><button class="btn btn-light btn-sm">Close image</button></form>
              <img src="{{ $images->first() }}" alt="{{ $product->name }}" loading="lazy">
            </dialog>
          @else
            <div class="storefront-detail-media storefront-image-empty">Image unavailable</div>
          @endif
        </div>
        <div class="col-md-6">
          <h1 class="section-title mb-2">{{ $product->name }}</h1>
          <p class="text-secondary small mb-3">SKU {{ $product->sku }}</p>
          <x-storefront.price :product="$product" class="fs-4 mb-3" />
          <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="shop-filter-chip" href="{{ route('shop', ['category' => $product->category->slug]) }}">
              {{ $product->category->category_name }}
            </a>
            @if ($tag?->is_active && $tag->category_id === $product->category_id)
              <a class="shop-filter-chip" href="{{ route('shop', ['category' => $product->category->slug, 'tag' => $tag->slug]) }}">
                {{ $tag->name }}
              </a>
            @endif
          </div>
          @if ($product->description)
            <p class="storefront-description mb-4">{{ $product->description }}</p>
          @endif

          @if ($product->stock_quantity)
            <p class="{{ $product->stock_status === 'low_stock' ? 'text-secondary' : 'storefront-positive' }} mb-2">
              {{ $product->stock_status === 'low_stock' ? 'Low stock' : 'In stock' }} ({{ $product->stock_quantity }} available)
            </p>
            <form method="POST" action="{{ route('cart.items.store') }}" class="mb-3" data-add-to-cart>
              @csrf
              <input type="hidden" name="product_id" value="{{ $product->id }}">
              <label for="quantity" class="form-label">Quantity</label>
              <div class="d-flex flex-wrap gap-2 align-items-center">
                <div class="storefront-quantity" data-quantity-control>
                  <button type="button" data-quantity-step="-1" aria-label="Decrease quantity" disabled>−</button>
                  <input type="number" name="quantity" id="quantity" value="1" min="1" max="{{ $product->stock_quantity }}"
                    step="1" inputmode="numeric" required>
                  <button type="button" data-quantity-step="1" aria-label="Increase quantity"
                    @disabled($product->stock_quantity <= 1)>+</button>
                </div>
                <button type="submit" class="btn btn-dark">Add to cart</button>
              </div>
            </form>
          @else
            <p class="text-secondary mb-3">Out of stock</p>
          @endif
          <x-storefront.wishlist-button :product="$product" class="btn btn-outline-dark d-inline-flex align-items-center gap-2">
            Wishlist
          </x-storefront.wishlist-button>
        </div>
      </div>
    </div>
  </main>
  @push('storefront-scripts')
    <script src="{{ asset('assets/js/product-gallery.js') }}"></script>
  @endpush
@endsection
