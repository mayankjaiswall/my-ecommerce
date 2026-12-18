<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    public const TYPES = ['percentage', 'fixed'];

    protected $fillable = [
        'code', 'discount_type', 'discount_value', 'minimum_order_amount', 'maximum_discount',
        'start_date', 'expiry_date', 'usage_limit', 'per_user_limit', 'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'minimum_order_amount' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'start_date' => 'immutable_date',
        'expiry_date' => 'immutable_date',
        'usage_limit' => 'integer',
        'per_user_limit' => 'integer',
        'is_active' => 'boolean',
    ];

    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $code) => self::normalizeCode($code));
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
