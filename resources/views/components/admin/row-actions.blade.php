@props(['name', 'edit', 'toggle', 'delete', 'active', 'editOnly' => false])

<div class="admin-table-actions">
    <a href="{{ $edit }}" class="admin-icon-btn admin-icon-btn--sm" title="Edit" aria-label="Edit {{ $name }}">
        <x-admin.icon name="edit" :size="15" />
    </a>

    @unless ($editOnly)
        <form method="POST" action="{{ $toggle }}" class="admin-table-action-form">
            @csrf
            @method('PATCH')
            <button type="submit" class="admin-icon-btn admin-icon-btn--sm" title="{{ $active ? 'Deactivate' : 'Activate' }}" aria-label="{{ $active ? 'Deactivate' : 'Activate' }} {{ $name }}">
                <x-admin.icon :name="$active ? 'pause' : 'play'" :size="15" />
            </button>
        </form>

        <form method="POST" action="{{ $delete }}" class="admin-table-action-form" data-confirm="Delete {{ $name }}? This cannot be undone.">
            @csrf
            @method('DELETE')
            <button type="submit" class="admin-icon-btn admin-icon-btn--sm admin-icon-btn--danger" title="Delete" aria-label="Delete {{ $name }}">
                <x-admin.icon name="trash" :size="15" />
            </button>
        </form>
    @endunless
</div>
