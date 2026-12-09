@extends('layouts.admin')

@section('page-title', 'Tags')
@section('page-subtitle', 'Manage the attribute filters shown under each category on the shop page')

@section('page-actions')
    <a href="{{ route('admin.tags.create') }}" class="admin-btn admin-btn--primary">
        <x-admin.icon name="plus" :size="16" /> Add tag
    </a>
@endsection

@section('content')

    @if (session('status') === 'tag-created')
        <div class="admin-alert admin-alert--success">Tag has been created.</div>
    @elseif (session('status') === 'tag-updated')
        <div class="admin-alert admin-alert--success">Tag details have been updated.</div>
    @elseif (session('status') === 'tag-activated')
        <div class="admin-alert admin-alert--success">Tag has been activated.</div>
    @elseif (session('status') === 'tag-deactivated')
        <div class="admin-alert admin-alert--success">Tag has been deactivated.</div>
    @elseif (session('status') === 'tag-deleted')
        <div class="admin-alert admin-alert--success">Tag has been deleted.</div>
    @endif

    <x-admin.filters table="tagsTable" placeholder="Search by tag or slug">
        <select data-filter="category" class="admin-filter-select" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->category_name }}</option>
            @endforeach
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
        <table id="tagsTable" class="admin-datatable" style="width: 100%;" data-admin-table data-noun="tags" data-sort="3" data-direction="desc">
            <thead>
                <tr>
                    <th>Tag</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="admin-dt-no-sort">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tags as $tag)
                    <tr data-status="{{ $tag->is_active ? 'active' : 'inactive' }}" data-category="{{ $tag->category_id }}" data-added="{{ $tag->created_at->timestamp }}">
                        <td data-order="{{ $tag->name }}">
                            <div class="admin-table-category__name">{{ $tag->name }}</div>
                            <div class="admin-table-category__slug">/{{ $tag->slug }}</div>
                        </td>
                        <td data-order="{{ $tag->category->category_name ?? '' }}">
                            {{ $tag->category->category_name ?? '—' }}
                        </td>
                        <td data-order="{{ $tag->is_active ? 1 : 0 }}">
                            @if ($tag->is_active)
                                <span class="admin-badge admin-badge--active">Active</span>
                            @else
                                <span class="admin-badge admin-badge--inactive">Inactive</span>
                            @endif
                        </td>
                        <td data-order="{{ $tag->created_at->timestamp }}">{{ $tag->created_at->format('M d, Y') }}</td>
                        <td>
                            <x-admin.row-actions :name="$tag->name" :active="$tag->is_active"
                                :edit="route('admin.tags.edit', $tag)"
                                :toggle="route('admin.tags.toggle-status', $tag)"
                                :delete="route('admin.tags.destroy', $tag)" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@endsection
