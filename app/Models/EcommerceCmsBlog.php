<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCmsBlog extends Model
{
    protected $table = 'ecommerce_cms_blogs';

    protected $fillable = [
        'blog_category_id', 'slug', 'title', 'excerpt', 'content',
        'image_path', 'author_name', 'is_published', 'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(EcommerceCmsBlogCategory::class, 'blog_category_id');
    }
}
