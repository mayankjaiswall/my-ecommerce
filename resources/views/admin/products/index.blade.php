@extends('layouts.admin')

@section('page-title', 'Products')
@section('page-subtitle', 'Manage your catalog, pricing, and stock levels')

@section('page-actions')
    <a href="{{ route('admin.products.create') }}" class="admin-btn admin-btn--primary">
        <x-admin.icon name="plus" :size="16" /> Add product
    </a>
@endsection

@section('content')

    @if (session('status') === 'product-created')
        <div class="admin-alert admin-alert--success">Product has been created.</div>
    @elseif (session('status') === 'product-updated')
        <div class="admin-alert admin-alert--success">Product details have been updated.</div>
    @elseif (session('status') === 'product-activated')
        <div class="admin-alert admin-alert--success">Product has been activated.</div>
    @elseif (session('status') === 'product-deactivated')
        <div class="admin-alert admin-alert--success">Product has been deactivated.</div>
    @elseif (session('status') === 'product-deleted')
        <div class="admin-alert admin-alert--success">Product has been deleted.</div>
    @endif

    <x-admin.filters table="productsTable" placeholder="Search by product or SKU">
        <select data-filter="category" class="admin-filter-select" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->category_name }}</option>
            @endforeach
        </select>

        <select data-filter="tag" data-depends-on="category" class="admin-filter-select" aria-label="Tag">
            <option value="">All tags</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->id }}" data-category="{{ $tag->category_id }}">{{ $tag->name }}</option>
            @endforeach
        </select>

        <select data-filter="stock" class="admin-filter-select" aria-label="Stock level">
            <option value="">All stock levels</option>
            <option value="attention">Needs restocking</option>
            <option value="in_stock">In stock</option>
            <option value="low_stock">Low stock</option>
            <option value="out_of_stock">Out of stock</option>
        </select>

        <select data-filter="status" class="admin-filter-select" aria-label="Status">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <select data-filter="added" data-type="days" class="admin-filter-select" aria-label="Added date">
            <option value="">Added any time</option>
            <option value="7">Added in last 7 days</option>
            <option value="30">Added in last 30 days</option>
            <option value="90">Added in last 90 days</option>
        </select>
    </x-admin.filters>

    <div class="admin-table-wrap">
        <table id="productsTable" class="admin-datatable" style="width: 100%;" data-admin-table data-noun="products" data-sort="0" data-direction="asc">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th class="admin-dt-no-sort">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr data-status="{{ $product->is_active ? 'active' : 'inactive' }}"
                        data-category="{{ $product->category_id }}"
                        data-tag="{{ $product->tag_id }}"
                        data-stock="{{ $product->stock_status }}{{ $product->stock_status === 'in_stock' ? '' : ' attention' }}"
                        data-added="{{ $product->created_at?->timestamp }}">
                        <td data-order="{{ $product->name }}">
                            <div class="admin-table-product">
                                <span class="admin-avatar admin-avatar--square">
                                    @if ($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                    @else
                                        {{ strtoupper(substr($product->name, 0, 1)) }}
                                    @endif
                                </span>
                                <div>
                                    <div class="admin-table-product__name">{{ $product->name }}</div>
                                    <div class="admin-table-product__sku">SKU: {{ $product->sku }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-order="{{ $product->category->category_name ?? '' }}">
                            {{ $product->category->category_name ?? '—' }}
                        </td>
                        <td data-order="{{ $product->price }}">
                            @if ($product->compare_price)
                                <span class="admin-price-old">${{ number_format($product->compare_price, 2) }}</span>
                            @endif
                            ${{ number_format($product->price, 2) }}
                        </td>
                        <td data-order="{{ $product->stock_quantity }}">
                            {{ $product->stock_quantity }} units
                        </td>
                        <td data-order="{{ $product->is_active ? 1 : 0 }}">
                            <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-start;">
                                @if ($product->is_active)
                                    <span class="admin-badge admin-badge--active">Active</span>
                                @else
                                    <span class="admin-badge admin-badge--inactive">Inactive</span>
                                @endif

                                @if ($product->stock_status === 'out_of_stock')
                                    <span class="admin-badge admin-badge--danger">Out of Stock</span>
                                @elseif ($product->stock_status === 'low_stock')
                                    <span class="admin-badge admin-badge--warning">Low Stock</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <x-admin.row-actions :name="$product->name" :active="$product->is_active"
                                :edit="route('admin.products.edit', $product)"
                                :toggle="route('admin.products.toggle-status', $product)"
                                :delete="route('admin.products.destroy', $product)" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@endsection
