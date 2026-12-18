<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    public const TYPES = ['home', 'office', 'other'];

    private const DETAILS = [
        'full_name', 'phone', 'alternate_phone', 'address_line_1', 'address_line_2',
        'city', 'state', 'postal_code', 'country', 'address_type',
    ];

    protected $fillable = [...self::DETAILS, 'is_default_shipping', 'is_default_billing'];

    protected $casts = [
        'is_default_shipping' => 'boolean',
        'is_default_billing' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function snapshot(): array
    {
        return $this->only(self::DETAILS);
    }
}
