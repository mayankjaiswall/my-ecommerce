<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('page-title', 'Dashboard') - Admin - {{ config('app.name', 'Laravel') }}</title>

    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Jost:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ filemtime(public_path('assets/css/admin.css')) }}">
    @stack('styles')
    <script>
        (function () {
            try {
                if (localStorage.getItem('admin-sidebar-collapsed') === '1') {
                    document.documentElement.classList.add('admin-sidebar-collapsed');
                }

                var stored = localStorage.getItem('admin-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('admin-theme-dark');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="admin-body">
    @php
        $authUser = auth()->user();

        $navGroups = [
            'Overview' => [
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
            ],
            'Catalog' => [
                ['label' => 'Products', 'icon' => 'box', 'route' => 'admin.products.index', 'active' => 'admin.products.*', 'count' => $stockAlertCount],
                ['label' => 'Categories', 'icon' => 'folder', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*'],
                ['label' => 'Tags', 'icon' => 'tag', 'route' => 'admin.tags.index', 'active' => 'admin.tags.*'],
            ],
            'Sales' => [
                ['label' => 'Orders', 'icon' => 'bag', 'route' => null],
                ['label' => 'Coupons', 'icon' => 'tag', 'route' => 'admin.coupons.index', 'active' => 'admin.coupons.*'],
            ],
            'People' => [
                ['label' => 'Users', 'icon' => 'users', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
                ['label' => 'My Profile', 'icon' => 'user', 'route' => 'admin.profile.edit', 'active' => 'admin.profile.*'],
            ],
        ];
    @endphp

    <div class="admin-shell">
        <div class="admin-overlay" id="adminOverlay"></div>

        <aside class="admin-sidebar" id="adminSidebar">
            <div class="admin-sidebar__brand">
                <a href="{{ route('admin.dashboard') }}" class="admin-sidebar__brand-logo">
                    <x-logo :light="true" class="admin-sidebar__brand-logo-img" />
                </a>
            </div>

            <nav class="admin-nav" aria-label="Admin">
                @foreach ($navGroups as $group => $links)
                    <div class="admin-nav__group">
                        <p class="admin-nav__label">{{ $group }}</p>
                        @foreach ($links as $link)
                            @if ($link['route'])
                                <a href="{{ route($link['route']) }}" title="{{ $link['label'] }}"
                                    class="admin-nav-link {{ request()->routeIs($link['active']) ? 'is-active' : '' }}"
                                    @if (request()->routeIs($link['active'])) aria-current="page" @endif>
                                    <span class="admin-nav-link__icon"><x-admin.icon :name="$link['icon']" :size="17" /></span>
                                    <span class="admin-nav-link__label">{{ $link['label'] }}</span>
                                    @if (! empty($link['count']))
                                        <span class="admin-nav-count" title="Products needing restock">{{ $link['count'] }}</span>
                                    @endif
                                </a>
                            @else
                                <span class="admin-nav-link is-disabled" title="{{ $link['label'] }} (coming soon)">
                                    <span class="admin-nav-link__icon"><x-admin.icon :name="$link['icon']" :size="17" /></span>
                                    <span class="admin-nav-link__label">{{ $link['label'] }}</span>
                                    <span class="admin-soon">Soon</span>
                                </span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="admin-sidebar__footer">
                <a href="{{ route('admin.profile.edit') }}" class="admin-sidebar__user" title="{{ $authUser->name }}">
                    <span class="admin-avatar">
                        @if ($authUser->avatar_url)
                            <img src="{{ $authUser->avatar_url }}" alt="">
                        @else
                            {{ strtoupper(substr($authUser->name ?? 'A', 0, 1)) }}
                        @endif
                    </span>
                    <span class="admin-sidebar__user-info">
                        <span class="admin-sidebar__user-name" style="display: block;">{{ $authUser->name }}</span>
                        <span class="admin-sidebar__user-role" style="display: block;">{{ $authUser->email }}</span>
                    </span>
                </a>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <button type="button" class="admin-icon-btn" id="adminSidebarToggle" aria-label="Toggle sidebar" title="Toggle sidebar">
                    <x-admin.icon name="menu" />
                </button>

                <form method="GET" action="{{ route('admin.products.index') }}" class="admin-search" role="search">
                    <x-admin.icon name="search" :size="16" />
                    <input type="search" name="q" id="adminSearchInput" value="{{ request()->routeIs('admin.products.index') ? request('q') : '' }}"
                        placeholder="Search products or SKU…" aria-label="Search products" autocomplete="off">
                    <kbd>/</kbd>
                </form>

                <div class="admin-topbar__right">
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="admin-icon-btn admin-topbar__store" title="View store" aria-label="View store">
                        <x-admin.icon name="external" />
                    </a>

                    <button type="button" class="admin-icon-btn" id="adminThemeToggle" aria-label="Toggle dark theme" aria-pressed="false" title="Switch to dark theme">
                        <x-admin.icon name="moon" class="admin-theme-toggle__icon--moon" />
                        <x-admin.icon name="sun" class="admin-theme-toggle__icon--sun" />
                    </button>

                    <details class="admin-dropdown">
                        <summary class="admin-icon-btn" aria-label="Stock alerts ({{ $stockAlertCount }})" title="Stock alerts">
                            <x-admin.icon name="bell" />
                            @if ($stockAlertCount)
                                <span class="admin-dot">{{ $stockAlertCount > 99 ? '99+' : $stockAlertCount }}</span>
                            @endif
                        </summary>
                        <div class="admin-dropdown__menu admin-dropdown__menu--wide">
                            <p class="admin-dropdown__title">Stock alerts</p>
                            @forelse ($stockAlerts as $alert)
                                <a href="{{ route('admin.products.edit', $alert) }}" class="admin-dropdown__item">
                                    <span>{{ $alert->name }}</span>
                                    @if ($alert->stock_status === 'out_of_stock')
                                        <span class="admin-badge admin-badge--danger">Out of stock</span>
                                    @else
                                        <span class="admin-badge admin-badge--warning">{{ $alert->stock_quantity }} left</span>
                                    @endif
                                </a>
                            @empty
                                <p class="admin-empty">No stock alerts right now.</p>
                            @endforelse
                            @if ($stockAlertCount > $stockAlerts->count())
                                <a href="{{ route('admin.products.index', ['stock' => 'attention']) }}" class="admin-dropdown__item">
                                    <span>View all {{ $stockAlertCount }} alerts</span>
                                </a>
                            @endif
                        </div>
                    </details>

                    <details class="admin-dropdown">
                        <summary class="admin-profile-trigger" aria-label="Account menu">
                            <span class="admin-avatar">
                                @if ($authUser->avatar_url)
                                    <img src="{{ $authUser->avatar_url }}" alt="">
                                @else
                                    {{ strtoupper(substr($authUser->name ?? 'A', 0, 1)) }}
                                @endif
                            </span>
                            <span class="admin-profile-trigger__text">
                                <span class="admin-profile-trigger__name">{{ $authUser->name }}</span>
                                <span class="admin-profile-trigger__role">Administrator</span>
                            </span>
                            <x-admin.icon name="chevron-down" :size="15" />
                        </summary>
                        <div class="admin-dropdown__menu">
                            <a href="{{ route('admin.profile.edit') }}" class="admin-dropdown__item">
                                <x-admin.icon name="user" :size="16" /> <span>My profile</span>
                            </a>
                            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="admin-dropdown__item">
                                <x-admin.icon name="external" :size="16" /> <span>View store</span>
                            </a>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="admin-dropdown__item admin-dropdown__item--danger">
                                    <x-admin.icon name="logout" :size="16" /> <span>Sign out</span>
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            <main class="admin-content">
                <div class="admin-page-header">
                    <div>
                        <div class="admin-breadcrumb">
                            <a href="{{ route('admin.dashboard') }}">Admin</a>
                            <span aria-hidden="true">/</span>
                            <span>@yield('page-title', 'Dashboard')</span>
                        </div>
                        <h1 class="admin-page-header__title">@yield('page-title', 'Dashboard')</h1>
                        <p class="admin-page-header__subtitle">@yield('page-subtitle', 'Welcome back to your admin panel')</p>
                    </div>
                    <div class="admin-page-header__actions">@yield('page-actions')</div>
                </div>

                @yield('content')
            </main>
        </div>
    </div>

    <dialog class="admin-modal" id="adminConfirm" aria-labelledby="adminConfirmTitle">
        <div class="admin-modal__icon"><x-admin.icon name="trash" :size="20" /></div>
        <h2 class="admin-modal__title" id="adminConfirmTitle">Confirm deletion</h2>
        <p class="admin-modal__message" id="adminConfirmMessage"></p>
        <div class="admin-modal__actions">
            <button type="button" class="admin-btn admin-btn--outline" id="adminConfirmCancel">Cancel</button>
            <button type="button" class="admin-btn admin-btn--danger" id="adminConfirmAccept">Delete</button>
        </div>
    </dialog>

    <script>
        (function () {
            var root = document.documentElement;
            var sidebar = document.getElementById('adminSidebar');
            var overlay = document.getElementById('adminOverlay');

            function store(key, value) {
                try { localStorage.setItem(key, value); } catch (e) {}
            }

            // Sidebar: off-canvas drawer on small screens, collapsible rail on desktop
            document.getElementById('adminSidebarToggle').addEventListener('click', function () {
                if (window.matchMedia('(max-width: 900px)').matches) {
                    sidebar.classList.toggle('is-open');
                    overlay.classList.toggle('is-open');
                    return;
                }

                var collapsed = root.classList.toggle('admin-sidebar-collapsed');
                store('admin-sidebar-collapsed', collapsed ? '1' : '0');
                window.dispatchEvent(new Event('resize'));
            });

            overlay.addEventListener('click', function () {
                sidebar.classList.remove('is-open');
                overlay.classList.remove('is-open');
            });

            // Theme
            var themeToggle = document.getElementById('adminThemeToggle');

            function syncThemeToggle() {
                var dark = root.classList.contains('admin-theme-dark');
                themeToggle.setAttribute('aria-pressed', String(dark));
                themeToggle.title = dark ? 'Switch to light theme' : 'Switch to dark theme';
            }

            themeToggle.addEventListener('click', function () {
                var dark = root.classList.toggle('admin-theme-dark');
                store('admin-theme', dark ? 'dark' : 'light');
                syncThemeToggle();
                document.dispatchEvent(new CustomEvent('admin:themechange'));
            });

            syncThemeToggle();

            // Dropdowns close on outside click or Escape
            var dropdowns = document.querySelectorAll('.admin-dropdown');

            document.addEventListener('click', function (event) {
                dropdowns.forEach(function (dropdown) {
                    if (!dropdown.contains(event.target)) {
                        dropdown.open = false;
                    }
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    dropdowns.forEach(function (dropdown) { dropdown.open = false; });
                }

                // "/" jumps to the product search
                if (event.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName)) {
                    event.preventDefault();
                    document.getElementById('adminSearchInput').focus();
                }
            });

            // Confirmation dialog for any <form data-confirm="...">
            var dialog = document.getElementById('adminConfirm');
            var pendingForm = null;

            document.addEventListener('submit', function (event) {
                var message = event.target.getAttribute('data-confirm');

                if (!message) {
                    return;
                }

                event.preventDefault();
                pendingForm = event.target;
                document.getElementById('adminConfirmMessage').textContent = message;
                dialog.showModal();
            });

            document.getElementById('adminConfirmCancel').addEventListener('click', function () {
                dialog.close();
            });

            document.getElementById('adminConfirmAccept').addEventListener('click', function () {
                this.disabled = true;
                pendingForm.submit();
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
