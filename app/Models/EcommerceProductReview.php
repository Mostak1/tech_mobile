<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceProductReview extends Model
{
    protected $table = 'ecommerce_product_reviews';

    protected $fillable = [
        'product_id', 'ecommerce_client_id', 'reviewer_name',
        'rating', 'comment', 'images', 'is_approved',
    ];

    protected $casts = [
        'rating' => 'integer',
        'images' => 'array',
        'is_approved' => 'boolean',
    ];
}
