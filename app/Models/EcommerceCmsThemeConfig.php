<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCmsThemeConfig extends Model
{
    protected $table = 'ecommerce_cms_theme_configs';

    protected $guarded = ['id'];

    protected $casts = [
        'palette' => 'array',
        'layout_config' => 'array',
    ];
}
