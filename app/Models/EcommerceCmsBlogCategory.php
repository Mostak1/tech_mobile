<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCmsBlogCategory extends Model
{
    protected $table = 'ecommerce_cms_blog_categories';

    protected $fillable = ['slug', 'name', 'description', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function blogs()
    {
        return $this->hasMany(EcommerceCmsBlog::class, 'blog_category_id');
    }
}
