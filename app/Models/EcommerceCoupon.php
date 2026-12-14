<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCoupon extends Model
{
    protected $table = 'ecommerce_coupons';

    protected $fillable = [
        'code', 'type', 'value', 'min_order', 'max_discount',
        'starts_at', 'ends_at', 'usage_limit', 'used_count', 'is_active',
    ];

    protected $casts = [
        'value' => 'float',
        'min_order' => 'float',
        'max_discount' => 'float',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'is_active' => 'boolean',
    ];
}
