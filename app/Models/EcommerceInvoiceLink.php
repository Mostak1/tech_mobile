<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceInvoiceLink extends Model
{
    protected $table = 'ecommerce_invoice_links';

    protected $fillable = ['online_order_id', 'slug'];

    public function order()
    {
        return $this->belongsTo(OnlineOrder::class, 'online_order_id');
    }
}
