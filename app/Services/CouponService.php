<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function evaluate(string $code, User $user, BigDecimal $subtotal, bool $lock = false): array
    {
        $coupon = Coupon::query()->where('code', Coupon::normalizeCode($code))
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
        $today = today();

        $message = match (true) {
            $coupon === null => 'This coupon code was not found.',
            ! $coupon->is_active => 'This coupon is inactive.',
            $coupon->start_date->isAfter($today) => 'This coupon is not available yet.',
            $coupon->expiry_date->isBefore($today) => 'This coupon has expired.',
            $subtotal->isLessThan($coupon->minimum_order_amount) =>
                "This coupon requires a cart subtotal of \${$coupon->minimum_order_amount}.",
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['coupon_code' => $message]);
        }

        // A locking read sees uses committed after this order transaction began.
        $usages = $coupon->usages()->when($lock, fn ($query) => $query->lockForUpdate());
        if ($coupon->usage_limit !== null && $usages->count() >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'This coupon has reached its usage limit.']);
        }

        if ($usages->where('user_id', $user->id)->count() >= $coupon->per_user_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'You have reached your usage limit for this coupon.']);
        }

        $discount = BigDecimal::of($coupon->discount_value);
        if ($coupon->discount_type === 'percentage') {
            $discount = $subtotal->multipliedBy($discount)->dividedBy(100, 2, RoundingMode::HALF_UP);
            if ($coupon->maximum_discount !== null) {
                $discount = BigDecimal::min($discount, $coupon->maximum_discount);
            }
        }

        return ['coupon' => $coupon, 'discount' => BigDecimal::min($discount, $subtotal)];
    }
}
