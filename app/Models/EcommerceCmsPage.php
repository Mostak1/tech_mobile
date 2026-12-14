<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCmsPage extends Model
{
    protected $table = 'ecommerce_cms_pages';

    protected $fillable = ['slug', 'title', 'content', 'is_published', 'sort_order'];

    protected $casts = [
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];
}
