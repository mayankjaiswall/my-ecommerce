@extends('layouts.admin')

@section('page-title', 'Users')
@section('page-subtitle', 'View, edit, and manage all registered accounts')

@section('content')

    @if (session('status') === 'user-updated')
        <div class="admin-alert admin-alert--success">User details have been updated.</div>
    @elseif (session('status') === 'user-activated')
        <div class="admin-alert admin-alert--success">User account has been activated.</div>
    @elseif (session('status') === 'user-deactivated')
        <div class="admin-alert admin-alert--success">User account has been deactivated.</div>
    @elseif (session('status') === 'user-deleted')
        <div class="admin-alert admin-alert--success">User account has been deleted.</div>
    @endif

    @if (session('error'))
        <div class="admin-alert admin-alert--danger">{{ session('error') }}</div>
    @endif

    <x-admin.filters table="usersTable" placeholder="Search by name or email">
        <select data-filter="role" class="admin-filter-select" aria-label="Role">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->name }}">{{ \Illuminate\Support\Str::title(str_replace('_', ' ', $role->name)) }}</option>
            @endforeach
        </select>

        <select data-filter="status" class="admin-filter-select" aria-label="Status">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <select data-filter="added" data-type="days" class="admin-filter-select" aria-label="Joined date">
            <option value="">Joined any time</option>
            <option value="7">Joined in last 7 days</option>
            <option value="30">Joined in last 30 days</option>
            <option value="90">Joined in last 90 days</option>
        </select>
    </x-admin.filters>

    <div class="admin-table-wrap">
        <table id="usersTable" class="admin-datatable" style="width: 100%;" data-admin-table data-noun="users" data-sort="3" data-direction="desc">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th class="admin-dt-no-sort">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr data-role="{{ $user->role->name ?? '' }}" data-status="{{ $user->is_active ? 'active' : 'inactive' }}" data-added="{{ $user->created_at->timestamp }}">
                        <td data-order="{{ $user->name }}">
                            <div class="admin-table-user">
                                <span class="admin-avatar">
                                    @if ($user->avatar_url)
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                                    @else
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    @endif
                                </span>
                                <div>
                                    <div class="admin-table-user__name">{{ $user->name }}</div>
                                    <div class="admin-table-user__email">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-order="{{ $user->isAdmin() ? 'admin' : ($user->role->name ?? '') }}">
                            @if ($user->isAdmin())
                                <span class="admin-badge admin-badge--admin">Admin</span>
                            @else
                                <span class="admin-badge admin-badge--user">
                                    {{ $user->role ? \Illuminate\Support\Str::title(str_replace('_', ' ', $user->role->name)) : 'Customer' }}
                                </span>
                            @endif
                        </td>
                        <td data-order="{{ $user->is_active ? 1 : 0 }}">
                            @if ($user->is_active)
                                <span class="admin-badge admin-badge--active">Active</span>
                            @else
                                <span class="admin-badge admin-badge--inactive">Inactive</span>
                            @endif
                        </td>
                        <td data-order="{{ $user->created_at->timestamp }}">{{ $user->created_at->format('M d, Y') }}</td>
                        <td>
                            <x-admin.row-actions :name="$user->name" :active="$user->is_active"
                                :edit="route('admin.users.edit', $user)"
                                :toggle="route('admin.users.toggle-status', $user)"
                                :delete="route('admin.users.destroy', $user)"
                                :edit-only="$user->id === auth()->id()" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@endsection
