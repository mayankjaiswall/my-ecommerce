@extends('layouts.admin')

@section('page-title', 'Coupons')

@section('content')
    @if (session('coupon_status'))
        <div class="admin-alert admin-alert--success" role="status">{{ session('coupon_status') }}</div>
    @endif

    <section class="admin-panel">
        <div class="admin-panel__header">
            <h3 class="admin-panel__title">Checkout coupons</h3>
            <a href="{{ route('admin.coupons.create') }}" class="admin-btn admin-btn--primary">Add coupon</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th>Code</th><th>Discount</th><th>Valid dates</th><th>Redemptions</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td>{{ $coupon->code }}</td>
                            <td>
                                @if ($coupon->discount_type === 'percentage')
                                    {{ $coupon->discount_value }}%
                                @else
                                    <x-storefront.amount :amount="$coupon->discount_value" />
                                @endif
                            </td>
                            <td>{{ $coupon->start_date->toDateString() }} through {{ $coupon->expiry_date->toDateString() }}</td>
                            <td>{{ $coupon->usages_count }}{{ $coupon->usage_limit === null ? '' : ' / ' . $coupon->usage_limit }}</td>
                            <td>{{ $coupon->is_active ? 'Enabled' : 'Disabled' }}</td>
                            <td><a class="admin-btn admin-btn--outline" href="{{ route('admin.coupons.edit', $coupon) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No coupons have been created.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($coupons->hasPages())
            <nav class="admin-form-actions" aria-label="Coupon pages">
                @if ($coupons->previousPageUrl())
                    <a class="admin-btn admin-btn--outline" href="{{ $coupons->previousPageUrl() }}">Previous</a>
                @endif
                @if ($coupons->nextPageUrl())
                    <a class="admin-btn admin-btn--outline" href="{{ $coupons->nextPageUrl() }}">Next</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
