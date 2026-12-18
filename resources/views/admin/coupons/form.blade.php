@extends('layouts.admin')

@section('page-title', $coupon->exists ? 'Edit coupon' : 'Add coupon')

@section('content')
    @php
        $fields = [
            'code' => ['Code', 'text', $coupon->code, true, ['maxlength' => '50']],
            'discount_value' => ['Discount value (% or USD)', 'number', $coupon->discount_value, true, ['min' => '0.01', 'step' => '0.01']],
            'minimum_order_amount' => ['Minimum cart subtotal (USD)', 'number', $coupon->minimum_order_amount ?? '0.00', true, ['min' => '0', 'step' => '0.01']],
            'maximum_discount' => ['Percentage discount cap (USD, optional)', 'number', $coupon->maximum_discount, false, ['min' => '0.01', 'step' => '0.01']],
            'start_date' => ['Starts on', 'date', $coupon->start_date?->toDateString(), true, []],
            'expiry_date' => ['Valid through', 'date', $coupon->expiry_date?->toDateString(), true, []],
            'usage_limit' => ['Total redemption limit (optional)', 'number', $coupon->usage_limit, false, ['min' => '1']],
            'per_user_limit' => ['Redemptions per customer', 'number', $coupon->per_user_limit, true, ['min' => '1']],
        ];
    @endphp

    <div class="admin-panel">
        <form method="POST" class="admin-form" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
            @csrf
            @if ($coupon->exists)
                @method('PUT')
            @endif

            <div class="admin-form-grid">
                <div class="admin-form-row">
                    <label for="discount_type" class="admin-form-label">Discount type</label>
                    <select name="discount_type" id="discount_type" class="admin-form-input" required>
                        @foreach (\App\Models\Coupon::TYPES as $type)
                            <option value="{{ $type }}" @selected(old('discount_type', $coupon->discount_type) === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    @error('discount_type')
                        <span class="admin-form-error">{{ $message }}</span>
                    @enderror
                </div>
                @foreach ($fields as $name => [$label, $type, $default, $required, $attributes])
                    @php($value = old($name, $default))
                    <div class="admin-form-row">
                        <label for="{{ $name }}" class="admin-form-label">{{ $label }}</label>
                        <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" class="admin-form-input"
                            value="{{ is_scalar($value) ? $value : '' }}" @required($required)
                            @foreach ($attributes as $attribute => $setting) {{ $attribute }}="{{ $setting }}" @endforeach>
                        @error($name)
                            <span class="admin-form-error">{{ $message }}</span>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="admin-form-row">
                <label for="is_active">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $coupon->is_active))>
                    Coupon enabled
                </label>
                @error('is_active')
                    <span class="admin-form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="admin-form-actions admin-form-actions--split">
                <a href="{{ route('admin.coupons.index') }}" class="admin-btn admin-btn--outline">Cancel</a>
                <button type="submit" class="admin-btn admin-btn--primary">Save coupon</button>
            </div>
        </form>
    </div>
@endsection
