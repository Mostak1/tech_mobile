<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceOrderAttribution extends Model
{
    protected $table = 'ecommerce_order_attributions';

    protected $fillable = [
        'online_order_id', 'fbclid', 'fbp', 'fbc',
        'utm_source', 'utm_medium', 'utm_campaign', 'landing_url',
    ];
}
