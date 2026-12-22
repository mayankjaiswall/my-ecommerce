@extends('layouts.app')

@section('title', 'My Account')

@section('content')
  @php
    $firstName = \Illuminate\Support\Str::before(trim($user->name ?? ''), ' ') ?: 'there';
    $initial = strtoupper(mb_substr($user->name ?? 'A', 0, 1));
    $memberSince = $user->created_at?->format('F Y');
    $firebaseEnabled = config('firebase.enabled');
  @endphp

  <main>
    <div class="container mw-1620 bg-white border-radius-10">
      <div class="mb-3 mb-xl-4 pt-1 pb-2"></div>

      <section class="container my-account">
        {{-- Welcome banner --}}
        <header class="acct-hero">
          <div class="acct-hero__identity">
            <span class="acct-hero__avatar">
              @if ($user->avatar_url)
                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
              @else
                {{ $initial }}
              @endif
            </span>
            <div class="acct-hero__text">
              <p class="acct-hero__eyebrow">My Account</p>
              <h1 class="acct-hero__title">Welcome back, {{ $firstName }}</h1>
              <p class="acct-hero__sub">
                {{ $user->email }}@if ($memberSince) <span aria-hidden="true">·</span> Member since {{ $memberSince }}@endif
              </p>
            </div>
          </div>
          <div class="acct-hero__actions">
            <a href="{{ route('shop') }}" class="acct-btn acct-btn--light">Continue shopping</a>
            <button type="button" class="acct-btn acct-btn--ghost" data-account-goto="profile">Edit profile</button>
          </div>
        </header>

        <div class="row g-4">
          <div class="col-lg-3">
            <ul class="account-nav account-sidebar" aria-label="Account menu">
              <li>
                <a href="#account-dashboard" class="menu-link menu-link_active" data-account-tab="dashboard" aria-current="page">
                  <i class="fa fa-th-large" aria-hidden="true"></i> Dashboard
                </a>
              </li>
              <li>
                <a href="#account-profile" class="menu-link" data-account-tab="profile">
                  <i class="fa fa-user-o" aria-hidden="true"></i> Profile
                </a>
              </li>
              <li>
                <a href="#account-orders" class="menu-link" data-account-tab="orders">
                  <i class="fa fa-shopping-bag" aria-hidden="true"></i> My Orders
                  @if ($ordersCount)
                    <span class="acct-count">{{ $ordersCount }}</span>
                  @endif
                </a>
              </li>
              <li>
                <a href="{{ route('wishlist') }}" class="menu-link">
                  <i class="fa fa-heart-o" aria-hidden="true"></i> Wishlist
                </a>
              </li>
              <li>
                <a href="{{ route('addresses.index') }}" class="menu-link">
                  <i class="fa fa-map-marker" aria-hidden="true"></i> Addresses
                </a>
              </li>
              <li>
                <a href="#account-password" class="menu-link" data-account-tab="password">
                  <i class="fa fa-lock" aria-hidden="true"></i> Change Password
                </a>
              </li>
              <li class="account-sidebar__divider">
                <form method="POST" action="{{ route('logout') }}" @if ($firebaseEnabled) data-firebase-action="sign-out" @endif>
                  @csrf
                  <button type="submit" class="menu-link account-sidebar__logout border-0 bg-transparent text-uppercase fw-medium" @disabled($firebaseEnabled)>
                    <i class="fa fa-sign-out" aria-hidden="true"></i> Logout
                  </button>
                </form>
              </li>
            </ul>
          </div>

          <div class="col-lg-9">
            <div class="page-content" id="accountContent">

              {{-- ============ Dashboard ============ --}}
              <div id="account-dashboard" class="my-account__dashboard account-panel is-active" data-account-panel="dashboard">
                <div class="acct-stats">
                  <button type="button" class="acct-stat" data-account-goto="orders">
                    <span class="acct-stat__icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></span>
                    <span class="acct-stat__value">{{ $ordersCount }}</span>
                    <span class="acct-stat__label">{{ \Illuminate\Support\Str::plural('Order', $ordersCount) }} placed</span>
                  </button>
                  <a href="{{ route('wishlist') }}" class="acct-stat">
                    <span class="acct-stat__icon"><i class="fa fa-heart-o" aria-hidden="true"></i></span>
                    <span class="acct-stat__value" data-acct-wishlist-count>0</span>
                    <span class="acct-stat__label">Wishlist items</span>
                  </a>
                  <a href="{{ route('addresses.index') }}" class="acct-stat">
                    <span class="acct-stat__icon"><i class="fa fa-map-marker" aria-hidden="true"></i></span>
                    <span class="acct-stat__value">{{ $addressesCount }}</span>
                    <span class="acct-stat__label">Saved {{ \Illuminate\Support\Str::plural('address', $addressesCount) }}</span>
                  </a>
                </div>

                <div class="acct-section-head">
                  <h2 class="acct-section-title">Recent orders</h2>
                  @if ($orders->count() > 0)
                    <button type="button" class="acct-link" data-account-goto="orders">
                      View all <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </button>
                  @endif
                </div>

                @forelse ($orders->take(3) as $order)
                  @include('account.order-card', ['order' => $order])
                @empty
                  <div class="acct-empty">
                    <span class="acct-empty__icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></span>
                    <h3 class="acct-empty__title">No orders yet</h3>
                    <p class="acct-empty__text">When you place an order it will show up here, so you can follow it any time.</p>
                    <a href="{{ route('shop') }}" class="acct-btn acct-btn--dark">Start shopping</a>
                  </div>
                @endforelse

                <div class="acct-section-head mt-4">
                  <h2 class="acct-section-title">Quick links</h2>
                </div>
                <div class="acct-actions">
                  <button type="button" class="acct-action" data-account-goto="profile">
                    <i class="fa fa-user-o" aria-hidden="true"></i>
                    <span><strong>Profile</strong><small>Photo and personal details</small></span>
                  </button>
                  <a href="{{ route('addresses.index') }}" class="acct-action">
                    <i class="fa fa-map-marker" aria-hidden="true"></i>
                    <span><strong>Addresses</strong><small>Manage where we deliver</small></span>
                  </a>
                  <a href="{{ route('wishlist') }}" class="acct-action">
                    <i class="fa fa-heart-o" aria-hidden="true"></i>
                    <span><strong>Wishlist</strong><small>Pieces you've saved</small></span>
                  </a>
                  <a href="{{ route('contact') }}" class="acct-action">
                    <i class="fa fa-comments-o" aria-hidden="true"></i>
                    <span><strong>Need help?</strong><small>Get in touch with us</small></span>
                  </a>
                </div>

                <div class="acct-section-head mt-4">
                  <h2 class="acct-section-title">Default address</h2>
                  <a href="{{ route('addresses.index') }}" class="acct-link">
                    {{ $defaultAddress ? 'Manage' : 'Add address' }} <i class="fa fa-angle-right" aria-hidden="true"></i>
                  </a>
                </div>
                @if ($defaultAddress)
                  <div class="acct-card">
                    @include('addresses.details', ['details' => $defaultAddress->snapshot()])
                  </div>
                @else
                  <div class="acct-card acct-card--muted">
                    <p class="mb-0 text-secondary">You haven't saved an address yet. Add one to make checkout faster.</p>
                  </div>
                @endif
              </div>

              {{-- ============ Profile ============ --}}
              <div id="account-profile" class="account-panel" data-account-panel="profile" hidden>
                <div class="acct-section-head">
                  <h2 class="acct-section-title">Profile</h2>
                </div>

                @if (session('status') === 'avatar-updated')
                  <div class="alert alert-success" role="alert">Your profile photo has been updated.</div>
                @elseif (session('status') === 'avatar-removed')
                  <div class="alert alert-success" role="alert">Your profile photo has been removed.</div>
                @endif

                <div class="account-info-card account-info-card--photo mb-4">
                  <div class="account-avatar-uploader">
                    <span class="account-avatar" id="accountAvatarPreview">
                      @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                      @else
                        {{ $initial }}
                      @endif
                    </span>

                    <div class="account-avatar-actions">
                      <form method="POST" action="{{ route('account.avatar.update') }}" enctype="multipart/form-data" id="accountAvatarForm">
                        @csrf
                        @method('PUT')

                        <label for="accountAvatarInput" class="btn btn-outline-dark btn-sm text-uppercase fw-medium account-avatar-label">
                          Choose Photo
                          <input type="file" id="accountAvatarInput" name="avatar" accept="image/png,image/jpeg,image/webp" class="account-avatar-input">
                        </label>

                        <div class="account-avatar-save-row" id="accountAvatarSaveRow" hidden>
                          <button type="submit" class="btn btn-dark btn-sm text-uppercase fw-medium">Save Photo</button>
                          <button type="button" class="btn-link default-underline fw-medium text-uppercase p-0" id="accountAvatarCancel">Cancel</button>
                        </div>

                        <p class="account-avatar-hint mb-0 mt-2">JPG, PNG or WEBP. Max 2MB.</p>
                        @error('avatar')
                          <p class="text-danger small mb-0 mt-1">{{ $message }}</p>
                        @enderror
                      </form>

                      @if ($user->avatar)
                        <form method="POST" action="{{ route('account.avatar.destroy') }}" class="mt-1">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn-link default-underline fw-medium text-uppercase p-0 text-danger">Remove Photo</button>
                        </form>
                      @endif
                    </div>
                  </div>
                </div>

                <div class="account-info-card">
                  <div>
                    <span class="account-info-card__label">Full Name</span>
                    <span class="account-info-card__value">{{ $user->name }}</span>
                  </div>
                  <div>
                    <span class="account-info-card__label">Email Address</span>
                    <span class="account-info-card__value text-break">{{ $user->email }}</span>
                  </div>
                  @if ($memberSince)
                    <div>
                      <span class="account-info-card__label">Member Since</span>
                      <span class="account-info-card__value">{{ $memberSince }}</span>
                    </div>
                  @endif
                </div>
              </div>

              {{-- ============ Orders ============ --}}
              <div id="account-orders" class="account-panel" data-account-panel="orders" hidden>
                <div class="acct-section-head">
                  <h2 class="acct-section-title">My Orders</h2>
                  @if ($ordersCount > $orders->count())
                    <span class="text-secondary small">Showing your {{ $orders->count() }} most recent orders</span>
                  @endif
                </div>

                @forelse ($orders as $order)
                  @include('account.order-card', ['order' => $order])
                @empty
                  <div class="acct-empty">
                    <span class="acct-empty__icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></span>
                    <h3 class="acct-empty__title">No orders yet</h3>
                    <p class="acct-empty__text">Once you place an order, you'll be able to review it here.</p>
                    <a href="{{ route('shop') }}" class="acct-btn acct-btn--dark">Start shopping</a>
                  </div>
                @endforelse
              </div>

              {{-- ============ Password ============ --}}
              <div id="account-password" class="account-panel" data-account-panel="password" hidden>
                <div class="acct-section-head">
                  <h2 class="acct-section-title">Change Password</h2>
                </div>
                <div class="acct-empty acct-empty--left">
                  <span class="acct-empty__icon"><i class="fa fa-lock" aria-hidden="true"></i></span>
                  <h3 class="acct-empty__title">Keep your account secure</h3>
                  <p class="acct-empty__text">
                    To set a new password, sign out and use “Forgot password?” on the sign-in page. We'll send a secure link to
                    <strong class="text-break">{{ $user->email }}</strong>.
                  </p>
                </div>
              </div>

            </div>
          </div>
        </div>
      </section>

      <div class="mb-3 mb-xl-5 pt-1 pb-4"></div>
    </div>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var tabLinks = document.querySelectorAll('[data-account-tab]');
      var panels = document.querySelectorAll('[data-account-panel]');
      var content = document.getElementById('accountContent');

      function activateTab(target, options) {
        var link = document.querySelector('[data-account-tab="' + target + '"]');

        if (!link) {
          return;
        }

        tabLinks.forEach(function (item) {
          item.classList.remove('menu-link_active');
          item.removeAttribute('aria-current');
        });

        panels.forEach(function (panel) {
          var isTarget = panel.getAttribute('data-account-panel') === target;

          panel.hidden = !isTarget;
          panel.classList.toggle('is-active', isTarget);
        });

        link.classList.add('menu-link_active');
        link.setAttribute('aria-current', 'page');

        if (options && options.scroll && window.innerWidth < 992 && content) {
          content.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }

      tabLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
          event.preventDefault();
          var target = link.getAttribute('data-account-tab');
          activateTab(target, { scroll: true });
          history.replaceState(null, '', '#account-' + target);
        });
      });

      document.querySelectorAll('[data-account-goto]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
          var target = trigger.getAttribute('data-account-goto');
          activateTab(target, { scroll: true });
          history.replaceState(null, '', '#account-' + target);
        });
      });

      if (window.location.hash) {
        activateTab(window.location.hash.replace('#account-', ''));
      }

      // Wishlist lives in localStorage (see assets/js/wishlist.js).
      var wishlistCount = document.querySelector('[data-acct-wishlist-count]');
      if (wishlistCount) {
        try {
          var saved = JSON.parse(window.localStorage.getItem('wishlist_items') || '[]');
          wishlistCount.textContent = Array.isArray(saved) ? saved.length : 0;
        } catch (e) {
          wishlistCount.textContent = 0;
        }
      }

      var avatarInput = document.getElementById('accountAvatarInput');
      var avatarPreview = document.getElementById('accountAvatarPreview');
      var avatarSaveRow = document.getElementById('accountAvatarSaveRow');
      var avatarCancelBtn = document.getElementById('accountAvatarCancel');
      var initialAvatarHtml = avatarPreview ? avatarPreview.innerHTML : '';

      if (avatarInput) {
        avatarInput.addEventListener('change', function () {
          var file = avatarInput.files && avatarInput.files[0];

          if (!file) {
            return;
          }

          var reader = new FileReader();
          reader.onload = function (event) {
            avatarPreview.innerHTML = '<img src="' + event.target.result + '" alt="Preview">';
            avatarSaveRow.hidden = false;
          };
          reader.readAsDataURL(file);
        });

        avatarCancelBtn.addEventListener('click', function () {
          avatarInput.value = '';
          avatarPreview.innerHTML = initialAvatarHtml;
          avatarSaveRow.hidden = true;
        });
      }
    });
  </script>
@endsection
