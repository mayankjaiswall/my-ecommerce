@extends('layouts.app')

@section('title', 'Shop')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section">
    <div class="container py-4 py-md-5" data-shop>
      <h1 class="section-title text-center mb-4">Shop</h1>
      <p data-shop-loading role="status" class="text-secondary small" hidden>Loading products…</p>
      <section data-shop-content aria-label="Shop products">
        @php
          $categoryLinkFilters = \Illuminate\Support\Arr::only($filters, ['q', 'sort']);
        @endphp
        <nav class="shop-filter-bar__tabs mb-3" aria-label="Product categories">
          <a href="{{ route('shop', $categoryLinkFilters) }}" data-shop-link
            class="shop-filter-tab {{ $selectedCategory === null ? 'is-active' : '' }}"
            @if ($selectedCategory === null) aria-current="true" @endif>All products</a>
          @foreach ($categories as $category)
            <a href="{{ route('shop', $categoryLinkFilters + ['category' => $category->slug]) }}" data-shop-link
              class="shop-filter-tab {{ $selectedCategory?->id === $category->id ? 'is-active' : '' }}"
              @if ($selectedCategory?->id === $category->id) aria-current="true" @endif>
              {{ $category->category_name }}
            </a>
          @endforeach
        </nav>

        <form action="{{ route('shop') }}" method="GET" data-shop-filters class="row g-2 g-md-3 align-items-end mb-4">
          @if ($selectedCategory)
            <input type="hidden" name="category" value="{{ $selectedCategory->slug }}">
          @endif
          <div class="col-12 col-md">
            <label class="form-label" for="product-search">Search products</label>
            <input type="search" class="form-control" name="q" id="product-search" maxlength="100"
              value="{{ $filters['q'] ?? '' }}" placeholder="Name, SKU or description">
          </div>
          <div class="col-6 col-md">
            <label class="form-label" for="product-tag">Tag</label>
            <select class="form-select" name="tag" id="product-tag">
              <option value="">All tags</option>
              @foreach ($tagCategories as $category)
                @if ($category->tags->isNotEmpty())
                  <optgroup label="{{ $category->category_name }}">
                    @foreach ($category->tags as $tag)
                      <option value="{{ $tag->slug }}" @selected($selectedTag?->id === $tag->id)>{{ $tag->name }}</option>
                    @endforeach
                  </optgroup>
                @endif
              @endforeach
            </select>
          </div>
          <div class="col-6 col-md">
            <label class="form-label" for="product-sort">Sort by</label>
            <select class="form-select" name="sort" id="product-sort">
              @foreach ($sorts as $key => $label)
                <option value="{{ $key }}" @selected(($filters['sort'] ?? '') === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12 col-md-auto d-flex flex-wrap gap-2 align-items-center">
            <button type="submit" class="btn btn-dark">Apply filters</button>
            @if ($filters)
              <a data-shop-link href="{{ route('shop') }}" class="btn btn-outline-dark">Clear</a>
            @endif
          </div>
        </form>

        @if ($products->isEmpty())
          <div class="text-center py-5">
            <h2 class="h4">No products found</h2>
            <p class="text-secondary">{{ $filters ? 'Try a different search or change the filters.' : 'Check back soon for new arrivals.' }}</p>
            @if ($filters || $products->currentPage() > 1)
              <a href="{{ route('shop') }}" data-shop-link class="btn btn-outline-dark">Browse all products</a>
            @endif
          </div>
        @else
          <p class="text-secondary small mb-3" data-shop-result-count tabindex="-1">
            Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} products
          </p>
          <div class="row g-3 g-lg-4">
            @foreach ($products as $product)
              <div class="col-6 col-md-4 col-lg-3">
                <x-storefront.product-card :product="$product" />
              </div>
            @endforeach
          </div>
          <div class="mt-4" data-shop-pagination>{{ $products->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        @endif
      </section>
    </div>
  </main>
  @push('storefront-scripts')
    <script src="{{ asset('assets/js/shop.js') }}"></script>
  @endpush
@endsection
