@props(['table', 'placeholder' => 'Search…'])

{{-- Search + filter bar for an admin list. Put <select data-filter="x"> in the slot; rows are matched on data-x. --}}
<div class="admin-filterbar" data-filters-for="{{ $table }}">
    <label class="admin-filterbar__search">
        <x-admin.icon name="search" :size="16" />
        <input type="search" data-filter-search placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off">
    </label>

    {{ $slot }}

    <button type="button" class="admin-filterbar__clear" data-filter-clear hidden>
        <x-admin.icon name="x" :size="14" /> Clear filters
    </button>
</div>

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/css/admin-datatable.css') }}?v={{ filemtime(public_path('assets/css/admin-datatable.css')) }}">
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/datatables.net@2.1.8/js/dataTables.min.js"></script>
        <script src="{{ asset('assets/js/admin-table.js') }}?v={{ filemtime(public_path('assets/js/admin-table.js')) }}"></script>
    @endpush
@endonce
