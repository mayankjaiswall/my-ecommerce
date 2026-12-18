<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', ['coupons' => Coupon::withCount('usages')->latest('id')->paginate(25)]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['is_active' => true, 'per_user_limit' => 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Coupon::create($this->details($request));

        return redirect()->route('admin.coupons.index')->with('coupon_status', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon]);
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->details($request, $coupon));

        return redirect()->route('admin.coupons.index')->with('coupon_status', 'Coupon updated.');
    }

    private function details(Request $request, ?Coupon $coupon = null): array
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => Coupon::normalizeCode($request->input('code'))]);
        }

        $limit = $request->input('discount_type') === 'percentage' ? '100' : '9999999999.99';
        $details = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/D', Rule::unique('coupons')->ignore($coupon?->id)],
            'discount_type' => ['required', Rule::in(Coupon::TYPES)],
            'discount_value' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:' . $limit],
            'minimum_order_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'maximum_discount' => ['exclude_unless:discount_type,percentage', 'nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'expiry_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'usage_limit' => ['nullable', 'integer', 'between:1,4294967295'],
            'per_user_limit' => ['required', 'integer', 'between:1,4294967295'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return $details + ['maximum_discount' => null, 'usage_limit' => null, 'is_active' => false];
    }
}
