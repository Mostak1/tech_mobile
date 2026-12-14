<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCustomerAddress extends Model
{
    protected $table = 'ecommerce_customer_addresses';

    protected $fillable = [
        'ecommerce_client_id', 'label', 'name', 'phone',
        'division', 'district', 'upazila', 'address',
        'is_default_shipping', 'is_default_billing',
    ];

    protected $casts = [
        'is_default_shipping' => 'boolean',
        'is_default_billing' => 'boolean',
    ];
}
