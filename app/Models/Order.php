<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const CASH_ON_DELIVERY = 'cash_on_delivery';
    public const PAYMENT_PENDING = 'pending';
    public const ORDER_PLACED = 'placed';

    protected $fillable = [
        'order_number', 'submission_token', 'coupon_id', 'coupon_code', 'currency', 'subtotal',
        'discount_amount', 'shipping_amount', 'total_amount', 'payment_method', 'payment_status',
        'order_status', 'shipping_address_snapshot', 'billing_address_snapshot', 'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'shipping_address_snapshot' => 'array',
        'billing_address_snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function couponUsage(): HasOne
    {
        return $this->hasOne(CouponUsage::class);
    }
}
