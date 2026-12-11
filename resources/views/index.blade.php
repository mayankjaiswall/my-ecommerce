@extends('layouts.app')
@section('content')
  <main>
    <section class="swiper-container js-swiper-slider swiper-number-pagination slideshow" data-settings='{
        "autoplay": {
          "delay": 5000
        },
        "slidesPerView": 1,
        "effect": "fade",
        "loop": true
      }'>
      <div class="swiper-wrapper">
        <div class="swiper-slide">
          <div class="overflow-hidden position-relative h-100">
            <div class="slideshow-character position-absolute bottom-0 pos_right-center">
              <img loading="lazy" src="{{ asset('assets/images/home/demo3/slideshow-character1.png')}}" width="542" height="733"
                alt="Woman Fashion 1"
                class="slideshow-character__img animate animate_fade animate_btt animate_delay-9 w-auto h-auto" />
              <div class="character_markup type2">
                <p
                  class="text-uppercase font-sofia mark-grey-color animate animate_fade animate_btt animate_delay-10 mb-0">
                  Dresses</p>
              </div>
            </div>
            <div class="slideshow-text container position-absolute start-50 top-50 translate-middle">
              <h6 class="text_dash text-uppercase fs-base fw-medium animate animate_fade animate_btt animate_delay-3">
                New Arrivals</h6>
              <h2 class="h1 fw-normal mb-0 animate animate_fade animate_btt animate_delay-5">Night Spring</h2>
              <h2 class="h1 fw-bold animate animate_fade animate_btt animate_delay-5">Dresses</h2>
              <a href="{{ route('shop', ['sort' => 'newest']) }}"
                class="btn-link btn-link_lg default-underline fw-medium animate animate_fade animate_btt animate_delay-7">Shop
                Now</a>
            </div>
          </div>
        </div>

        <div class="swiper-slide">
          <div class="overflow-hidden position-relative h-100">
            <div class="slideshow-character position-absolute bottom-0 pos_right-center">
              <img loading="lazy" src="{{ asset('assets/images/slideshow-character1.png')}}" width="400" height="733"
                alt="Woman Fashion 1"
                class="slideshow-character__img animate animate_fade animate_btt animate_delay-9 w-auto h-auto" />
              <div class="character_markup">
                <p class="text-uppercase font-sofia fw-bold animate animate_fade animate_rtl animate_delay-10">Summer
                </p>
              </div>
            </div>
            <div class="slideshow-text container position-absolute start-50 top-50 translate-middle">
              <h6 class="text_dash text-uppercase fs-base fw-medium animate animate_fade animate_btt animate_delay-3">
                New Arrivals</h6>
              <h2 class="h1 fw-normal mb-0 animate animate_fade animate_btt animate_delay-5">Night Spring</h2>
              <h2 class="h1 fw-bold animate animate_fade animate_btt animate_delay-5">Dresses</h2>
              <a href="{{ route('shop', ['sort' => 'newest']) }}"
                class="btn-link btn-link_lg default-underline fw-medium animate animate_fade animate_btt animate_delay-7">Shop
                Now</a>
            </div>
          </div>
        </div>

        <div class="swiper-slide">
          <div class="overflow-hidden position-relative h-100">
            <div class="slideshow-character position-absolute bottom-0 pos_right-center">
              <img loading="lazy" src="{{ asset('assets/images/slideshow-character2.png')}}" width="400" height="690"
                alt="Woman Fashion 2"
                class="slideshow-character__img animate animate_fade animate_rtl animate_delay-10 w-auto h-auto" />
            </div>
            <div class="slideshow-text container position-absolute start-50 top-50 translate-middle">
              <h6 class="text_dash text-uppercase fs-base fw-medium animate animate_fade animate_btt animate_delay-3">
                New Arrivals</h6>
              <h2 class="h1 fw-normal mb-0 animate animate_fade animate_btt animate_delay-5">Night Spring</h2>
              <h2 class="h1 fw-bold animate animate_fade animate_btt animate_delay-5">Dresses</h2>
              <a href="{{ route('shop', ['sort' => 'newest']) }}"
                class="btn-link btn-link_lg default-underline fw-medium animate animate_fade animate_btt animate_delay-7">Shop
                Now</a>
            </div>
          </div>
        </div>
      </div>

      <div class="container">
        <div
          class="slideshow-pagination slideshow-number-pagination d-flex align-items-center position-absolute bottom-0 mb-5">
        </div>
      </div>
    </section>
    <div class="container mw-1620 bg-white border-radius-10">
      <div class="mb-3 mb-xl-5 pt-1 pb-4"></div>
      <section class="category-carousel container">
        <h2 class="section-title text-center mb-3 pb-xl-2 mb-xl-4">You Might Like</h2>

        <div class="position-relative">
          <div class="swiper-container js-swiper-slider" data-settings='{
              "autoplay": {
                "delay": 5000
              },
              "slidesPerView": 8,
              "slidesPerGroup": 1,
              "effect": "none",
              "loop": true,
              "navigation": {
                "nextEl": ".products-carousel__next-1",
                "prevEl": ".products-carousel__prev-1"
              },
              "breakpoints": {
                "320": {
                  "slidesPerView": 2,
                  "slidesPerGroup": 2,
                  "spaceBetween": 15
                },
                "768": {
                  "slidesPerView": 4,
                  "slidesPerGroup": 4,
                  "spaceBetween": 30
                },
                "992": {
                  "slidesPerView": 6,
                  "slidesPerGroup": 1,
                  "spaceBetween": 45,
                  "pagination": false
                },
                "1200": {
                  "slidesPerView": 8,
                  "slidesPerGroup": 1,
                  "spaceBetween": 60,
                  "pagination": false
                }
              }
            }'>
            <div class="swiper-wrapper">
              @forelse ($categories as $category)
                <div class="swiper-slide">
                  @if ($category->image_url)
                    <img loading="lazy" class="storefront-category-image mb-3" src="{{ $category->image_url }}"
                      width="124" height="124" alt="{{ $category->category_name }}" />
                  @else
                    <span class="storefront-category-empty mb-3" aria-hidden="true">
                      {{ \Illuminate\Support\Str::substr($category->category_name, 0, 1) }}
                    </span>
                  @endif
                  <div class="text-center">
                    <a href="{{ route('shop', ['category' => $category->slug]) }}" class="menu-link fw-medium">
                      {{ \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower($category->category_name)) }}
                    </a>
                  </div>
                </div>
              @empty
                <div class="swiper-slide">
                  <div class="text-center text-secondary">No categories yet.</div>
                </div>
              @endforelse
            </div><!-- /.swiper-wrapper -->
          </div><!-- /.swiper-container js-swiper-slider -->

          <div
            class="products-carousel__prev products-carousel__prev-1 position-absolute top-50 d-flex align-items-center justify-content-center">
            <svg width="25" height="25" viewBox="0 0 25 25" xmlns="http://www.w3.org/2000/svg">
              <use href="#icon_prev_md" />
            </svg>
          </div><!-- /.products-carousel__prev -->
          <div
            class="products-carousel__next products-carousel__next-1 position-absolute top-50 d-flex align-items-center justify-content-center">
            <svg width="25" height="25" viewBox="0 0 25 25" xmlns="http://www.w3.org/2000/svg">
              <use href="#icon_next_md" />
            </svg>
          </div><!-- /.products-carousel__next -->
        </div><!-- /.position-relative -->
      </section>

      <div class="mb-3 mb-xl-5 pt-1 pb-4"></div>

      @if ($deals->isNotEmpty())
        <section class="hot-deals container storefront-section">
          <h2 class="section-title text-center mb-4">Hot Deals</h2>
          <div class="row g-3 g-lg-4">
            @foreach ($deals as $product)
              <div class="col-6 col-md-4 col-lg-3">
                <x-storefront.product-card :product="$product" />
              </div>
            @endforeach
          </div>
        </section>
      @endif

      @php
        $bannerCategories = $categories->whereIn('slug', ['blazers', 'sportswear'])->filter(fn ($category) => $category->image_url);
      @endphp
      @if ($bannerCategories->isNotEmpty())
        <section class="category-banner container storefront-section" aria-label="Shop collections">
          <div class="row g-3">
            @foreach ($bannerCategories as $category)
              <div class="col-md-6">
                <div class="category-banner__item border-radius-10">
                  <img loading="lazy" class="h-auto" src="{{ $category->image_url }}" width="690" height="665" alt="">
                  <div class="category-banner__item-content">
                    <h2 class="h3 mb-0">{{ $category->category_name }}</h2>
                    <a href="{{ route('shop', ['category' => $category->slug]) }}"
                      class="btn-link default-underline text-uppercase fw-medium">Shop now</a>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </section>
      @endif

      @if ($products->isNotEmpty())
        <section class="products-grid container storefront-section">
          <h2 class="section-title text-center mb-4">New Arrivals</h2>
          <div class="row g-3 g-lg-4">
            @foreach ($products as $product)
              <div class="col-6 col-md-4 col-lg-3">
                <x-storefront.product-card :product="$product" />
              </div>
            @endforeach
          </div>
          <div class="text-center mt-4">
            <a href="{{ route('shop', ['sort' => 'newest']) }}" class="btn btn-outline-dark">Shop all products</a>
          </div>
        </section>
      @endif
    </div>
  </main>
@endsection
