@extends('layouts.admin')

@section('page-title', 'Dashboard')
@section('page-subtitle', 'Welcome back, ' . explode(' ', auth()->user()->name)[0] . '. Here is how your store looks today.')

@section('page-actions')
    <a href="{{ route('admin.categories.create') }}" class="admin-btn admin-btn--outline">
        <x-admin.icon name="folder" :size="16" /> New category
    </a>
    <a href="{{ route('admin.products.create') }}" class="admin-btn admin-btn--primary">
        <x-admin.icon name="plus" :size="16" /> Add product
    </a>
@endsection

@section('content')

    <div class="admin-stats-grid">
        <a href="{{ route('admin.products.index') }}" class="admin-stat-card">
            <div class="admin-stat-card__top">
                <span class="admin-stat-card__label">Total products</span>
                <span class="admin-stat-card__icon"><x-admin.icon name="box" :size="20" /></span>
            </div>
            <div class="admin-stat-card__value">{{ number_format($totalProducts) }}</div>
            <div class="admin-stat-card__meta"><strong>{{ number_format($activeProducts) }}</strong> active on the storefront</div>
        </a>

        <div class="admin-stat-card">
            <div class="admin-stat-card__top">
                <span class="admin-stat-card__label">Inventory value</span>
                <span class="admin-stat-card__icon admin-stat-card__icon--success"><x-admin.icon name="dollar" :size="20" /></span>
            </div>
            <div class="admin-stat-card__value">${{ number_format($inventoryValue, 2) }}</div>
            <div class="admin-stat-card__meta"><strong>{{ number_format($unitsInStock) }}</strong> units in stock, at selling price</div>
        </div>

        <a href="{{ route('admin.products.index', ['stock' => 'attention']) }}" class="admin-stat-card">
            <div class="admin-stat-card__top">
                <span class="admin-stat-card__label">Needs restocking</span>
                <span class="admin-stat-card__icon admin-stat-card__icon--warning"><x-admin.icon name="alert" :size="20" /></span>
            </div>
            <div class="admin-stat-card__value">{{ number_format($lowStock + $outOfStock) }}</div>
            <div class="admin-stat-card__meta"><strong>{{ number_format($outOfStock) }}</strong> completely out of stock</div>
        </a>

        <a href="{{ route('admin.users.index') }}" class="admin-stat-card">
            <div class="admin-stat-card__top">
                <span class="admin-stat-card__label">Customers</span>
                <span class="admin-stat-card__icon admin-stat-card__icon--info"><x-admin.icon name="users" :size="20" /></span>
            </div>
            <div class="admin-stat-card__value">{{ number_format($totalCustomers) }}</div>
            <div class="admin-stat-card__meta"><strong>{{ number_format($totalAdmins) }}</strong> admin {{ \Illuminate\Support\Str::plural('account', $totalAdmins) }}</div>
        </a>
    </div>

    <div class="admin-panels-grid">
        <section class="admin-panel">
            <div class="admin-panel__header">
                <div>
                    <h2 class="admin-panel__title">New registrations</h2>
                    <p class="admin-panel__subtitle">Accounts created over the last 6 months · {{ number_format($newUsersThisMonth) }} this month</p>
                </div>
            </div>
            <div class="admin-chart-wrap">
                <canvas id="growthChart" role="img" aria-label="Line chart of new registrations per month"></canvas>
            </div>
            <table class="admin-sr-only">
                <caption>New registrations per month</caption>
                <tr><th>Month</th><th>Registrations</th></tr>
                @foreach ($trendLabels as $index => $label)
                    <tr><td>{{ $label }}</td><td>{{ $trendData[$index] }}</td></tr>
                @endforeach
            </table>
        </section>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <div>
                    <h2 class="admin-panel__title">Inventory health</h2>
                    <p class="admin-panel__subtitle">Products by stock level</p>
                </div>
            </div>

            <div class="admin-hero">
                <span class="admin-hero__value">{{ $totalProducts ? round($inStock / $totalProducts * 100) . '%' : '0' }}</span>
                <span class="admin-hero__label">{{ $totalProducts ? 'well stocked' : 'products yet' }}</span>
            </div>

            @php
                $stockLevels = [
                    ['key' => 'in_stock', 'label' => 'In stock', 'tone' => 'good', 'count' => $inStock],
                    ['key' => 'low_stock', 'label' => 'Low stock', 'tone' => 'warning', 'count' => $lowStock],
                    ['key' => 'out_of_stock', 'label' => 'Out of stock', 'tone' => 'critical', 'count' => $outOfStock],
                ];
            @endphp

            <div class="admin-meter" aria-hidden="true">
                @foreach ($stockLevels as $level)
                    @if ($level['count'])
                        <span class="admin-meter__segment admin-meter__segment--{{ $level['tone'] }}" style="flex: {{ $level['count'] }};"
                            title="{{ $level['label'] }}: {{ $level['count'] }}"></span>
                    @endif
                @endforeach
            </div>

            <div class="admin-legend">
                @foreach ($stockLevels as $level)
                    <a href="{{ route('admin.products.index', ['stock' => $level['key']]) }}" class="admin-legend__item">
                        <span class="admin-legend__dot admin-legend__dot--{{ $level['tone'] }}"></span>
                        <span>{{ $level['label'] }}</span>
                        <span class="admin-legend__value">{{ number_format($level['count']) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <div class="admin-panels-grid">
        <section class="admin-panel admin-panel--flush">
            <div class="admin-panel__header">
                <div>
                    <h2 class="admin-panel__title">Restock queue</h2>
                    <p class="admin-panel__subtitle">Lowest stock first</p>
                </div>
                <a href="{{ route('admin.products.index', ['stock' => 'attention']) }}" class="admin-panel__link">View all <x-admin.icon name="arrow-right" :size="14" /></a>
            </div>

            @if ($restockProducts->isEmpty())
                <div class="admin-empty">
                    <span class="admin-empty__icon"><x-admin.icon name="check" :size="20" /></span>
                    <p class="admin-empty__title">Nothing to restock</p>
                    <p>Products at or below their low stock threshold will show up here.</p>
                </div>
            @else
                <div class="admin-table-scroll">
                    <table class="admin-table">
                        <thead>
                            <tr><th>Product</th><th>Stock</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($restockProducts as $product)
                                <tr>
                                    <td>
                                        <div class="admin-table-product">
                                            <span class="admin-avatar admin-avatar--square">
                                                @if ($product->image_url)
                                                    <img src="{{ $product->image_url }}" alt="">
                                                @else
                                                    {{ strtoupper(substr($product->name, 0, 1)) }}
                                                @endif
                                            </span>
                                            <div>
                                                <div class="admin-table-product__name">{{ $product->name }}</div>
                                                <div class="admin-table-product__sku">{{ $product->sku }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="admin-num">{{ $product->stock_quantity }} / {{ $product->low_stock_threshold }} min</td>
                                    <td>
                                        @if ($product->stock_status === 'out_of_stock')
                                            <span class="admin-badge admin-badge--danger">Out of stock</span>
                                        @else
                                            <span class="admin-badge admin-badge--warning">Low stock</span>
                                        @endif
                                    </td>
                                    <td><a href="{{ route('admin.products.edit', $product) }}" class="admin-btn admin-btn--outline admin-btn--sm">Restock</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <div>
                    <h2 class="admin-panel__title">Products by category</h2>
                    <p class="admin-panel__subtitle">{{ number_format($totalCategories) }} {{ \Illuminate\Support\Str::plural('category', $totalCategories) }} · {{ number_format($totalTags) }} {{ \Illuminate\Support\Str::plural('tag', $totalTags) }}</p>
                </div>
                <a href="{{ route('admin.categories.index') }}" class="admin-panel__link">Manage <x-admin.icon name="arrow-right" :size="14" /></a>
            </div>

            @php $largestCategory = max(1, (int) $topCategories->max('products_count')); @endphp

            <div class="admin-bars">
                @forelse ($topCategories as $category)
                    <div title="{{ $category->category_name }}: {{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}">
                        <div class="admin-bar__head">
                            <span class="admin-bar__name">{{ $category->category_name }}</span>
                            <span class="admin-bar__value">{{ number_format($category->products_count) }}</span>
                        </div>
                        <div class="admin-bar__track">
                            <div class="admin-bar__fill" style="width: {{ $category->products_count / $largestCategory * 100 }}%;"></div>
                        </div>
                    </div>
                @empty
                    <div class="admin-empty">No categories yet.</div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="admin-panels-grid">
        <section class="admin-panel admin-panel--flush">
            <div class="admin-panel__header">
                <div>
                    <h2 class="admin-panel__title">Recently added products</h2>
                    <p class="admin-panel__subtitle">The latest additions to your catalog</p>
                </div>
                <a href="{{ route('admin.products.index') }}" class="admin-panel__link">All products <x-admin.icon name="arrow-right" :size="14" /></a>
            </div>

            @if ($recentProducts->isEmpty())
                <div class="admin-empty">
                    <span class="admin-empty__icon"><x-admin.icon name="box" :size="20" /></span>
                    <p class="admin-empty__title">Your catalog is empty</p>
                    <p>Add your first product to start selling.</p>
                    <a href="{{ route('admin.products.create') }}" class="admin-btn admin-btn--primary admin-btn--sm">Add product</a>
                </div>
            @else
                <div class="admin-table-scroll">
                    <table class="admin-table">
                        <thead>
                            <tr><th>Product</th><th>Category</th><th>Price</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($recentProducts as $product)
                                <tr>
                                    <td>
                                        <div class="admin-table-product">
                                            <span class="admin-avatar admin-avatar--square">
                                                @if ($product->image_url)
                                                    <img src="{{ $product->image_url }}" alt="">
                                                @else
                                                    {{ strtoupper(substr($product->name, 0, 1)) }}
                                                @endif
                                            </span>
                                            <div>
                                                <a href="{{ route('admin.products.edit', $product) }}" class="admin-table-product__name">{{ $product->name }}</a>
                                                <div class="admin-table-product__sku">{{ $product->sku }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $product->category->category_name ?? '—' }}</td>
                                    <td class="admin-num">${{ number_format($product->price, 2) }}</td>
                                    <td>
                                        <span class="admin-badge admin-badge--{{ $product->is_active ? 'active' : 'inactive' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="admin-panel admin-panel--flush">
            <div class="admin-panel__header">
                <div>
                    <h2 class="admin-panel__title">Newest users</h2>
                    <p class="admin-panel__subtitle">{{ number_format($totalUsers) }} total</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="admin-panel__link">All users <x-admin.icon name="arrow-right" :size="14" /></a>
            </div>

            <div class="admin-table-scroll">
                <table class="admin-table">
                    <tbody>
                        @forelse ($recentUsers as $recentUser)
                            <tr>
                                <td>
                                    <div class="admin-table-user">
                                        <span class="admin-avatar">
                                            @if ($recentUser->avatar_url)
                                                <img src="{{ $recentUser->avatar_url }}" alt="">
                                            @else
                                                {{ strtoupper(substr($recentUser->name, 0, 1)) }}
                                            @endif
                                        </span>
                                        <div>
                                            <div class="admin-table-user__name">{{ $recentUser->name }}</div>
                                            <div class="admin-table-user__email">{{ $recentUser->isAdmin() ? 'Admin' : 'Customer' }} · {{ $recentUser->created_at?->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td>No users yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            if (!window.Chart) {
                return;
            }

            function token(name) {
                return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            }

            var chart = new Chart(document.getElementById('growthChart'), {
                type: 'line',
                data: {
                    labels: @json($trendLabels),
                    datasets: [{
                        label: 'New accounts',
                        data: @json($trendData),
                        borderWidth: 2,
                        cubicInterpolationMode: 'monotone',
                        fill: true,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false }, tooltip: { padding: 10, displayColors: false } },
                    scales: {
                        y: { beginAtZero: true, suggestedMax: 4, ticks: { precision: 0 }, border: { display: false } },
                        x: { grid: { display: false } }
                    }
                }
            });

            function paint() {
                var dataset = chart.data.datasets[0];
                dataset.borderColor = token('--admin-chart');
                dataset.backgroundColor = token('--admin-chart-fill');
                dataset.pointBackgroundColor = token('--admin-chart');
                dataset.pointBorderColor = token('--admin-surface');
                chart.options.scales.y.grid.color = token('--admin-chart-grid');
                chart.options.scales.y.ticks.color = token('--admin-text-muted');
                chart.options.scales.x.ticks.color = token('--admin-text-muted');
                chart.update('none');
            }

            paint();
            document.addEventListener('admin:themechange', paint);
        })();
    </script>
@endpush
