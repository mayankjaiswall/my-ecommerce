@extends('layouts.admin')

@section('page-title', 'Categories')
@section('page-subtitle', 'Organize the storefront catalog into categories')

@section('page-actions')
    <a href="{{ route('admin.categories.create') }}" class="admin-btn admin-btn--primary">
        <x-admin.icon name="plus" :size="16" /> Add category
    </a>
@endsection

@section('content')

    @if (session('status') === 'category-created')
        <div class="admin-alert admin-alert--success">Category has been created.</div>
    @elseif (session('status') === 'category-updated')
        <div class="admin-alert admin-alert--success">Category details have been updated.</div>
    @elseif (session('status') === 'category-activated')
        <div class="admin-alert admin-alert--success">Category has been activated.</div>
    @elseif (session('status') === 'category-deactivated')
        <div class="admin-alert admin-alert--success">Category has been deactivated.</div>
    @elseif (session('status') === 'category-deleted')
        <div class="admin-alert admin-alert--success">Category has been deleted.</div>
    @elseif (session('status') === 'category-has-products')
        <div class="admin-alert admin-alert--danger">This category has products assigned to it. Reassign or remove those products before deleting it.</div>
    @endif

    <x-admin.filters table="categoriesTable" placeholder="Search by category or slug">
        <select data-filter="status" class="admin-filter-select" aria-label="Status">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <select data-filter="usage" class="admin-filter-select" aria-label="Products">
            <option value="">With or without products</option>
            <option value="used">Has products</option>
            <option value="empty">No products</option>
        </select>

        <select data-filter="added" data-type="days" class="admin-filter-select" aria-label="Added date">
            <option value="">Added any time</option>
            <option value="7">Added in last 7 days</option>
            <option value="30">Added in last 30 days</option>
            <option value="90">Added in last 90 days</option>
        </select>
    </x-admin.filters>

    <div class="admin-table-wrap">
        <table id="categoriesTable" class="admin-datatable" style="width: 100%;" data-admin-table data-noun="categories" data-sort="3" data-direction="desc">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="admin-dt-no-sort">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr data-status="{{ $category->is_active ? 'active' : 'inactive' }}"
                        data-usage="{{ $category->products_count ? 'used' : 'empty' }}"
                        data-added="{{ $category->created_at->timestamp }}">
                        <td data-order="{{ $category->category_name }}">
                            <div class="admin-table-category">
                                <span class="admin-avatar admin-avatar--square">
                                    @if ($category->image_url)
                                        <img src="{{ $category->image_url }}" alt="{{ $category->category_name }}">
                                    @else
                                        {{ strtoupper(substr($category->category_name, 0, 1)) }}
                                    @endif
                                </span>
                                <div>
                                    <div class="admin-table-category__name">{{ $category->category_name }}</div>
                                    <div class="admin-table-category__slug">/{{ $category->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="admin-num">{{ $category->products_count }}</td>
                        <td data-order="{{ $category->is_active ? 1 : 0 }}">
                            @if ($category->is_active)
                                <span class="admin-badge admin-badge--active">Active</span>
                            @else
                                <span class="admin-badge admin-badge--inactive">Inactive</span>
                            @endif
                        </td>
                        <td data-order="{{ $category->created_at->timestamp }}">{{ $category->created_at->format('M d, Y') }}</td>
                        <td>
                            <x-admin.row-actions :name="$category->category_name" :active="$category->is_active"
                                :edit="route('admin.categories.edit', $category)"
                                :toggle="route('admin.categories.toggle-status', $category)"
                                :delete="route('admin.categories.destroy', $category)" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@endsection
