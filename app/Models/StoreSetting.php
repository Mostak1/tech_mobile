<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'enabled', 'registration_enabled', 'require_invite_code', 'require_admin_approval',
        'store_name', 'logo_path', 'favicon_path',
        'primary_color', 'secondary_color', 'font_family',
        'hero_title', 'hero_subtitle', 'hero_image_path',
        'homepage_lineup', 'homepage_layout', 'active_theme', 'social_links',
        'default_warehouse_id', 'allow_overselling', 'hide_out_of_stock', 'hide_prices_for_guests', 'show_stock', 'currency_code', 'language',
        'contact_email', 'contact_phone', 'contact_address',
        'seo_meta_title', 'seo_meta_description',
        'meta_pixel_id', 'meta_pixel_enabled', 'gtm_id', 'gtm_enabled', 'ga4_id', 'ga4_enabled',
        'meta_capi_token', 'meta_capi_test_code', 'meta_capi_enabled', 'google_site_verification',
        'shipping_default_charge', 'shipping_district_charges',
        'whatsapp_message', 'contact_hours', 'contact_map_url',
        'topbar_text_left', 'topbar_text_right', 'footer_text',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'registration_enabled' => 'boolean',
        'require_invite_code' => 'boolean',
        'require_admin_approval' => 'boolean',
        'allow_overselling' => 'boolean',
        'hide_out_of_stock' => 'boolean',
        'hide_prices_for_guests' => 'boolean',
        'show_stock' => 'boolean',
        'meta_pixel_enabled' => 'boolean',
        'gtm_enabled' => 'boolean',
        'ga4_enabled' => 'boolean',
        'meta_capi_enabled' => 'boolean',
        'homepage_lineup' => 'array',
        'social_links' => 'array',
        'shipping_district_charges' => 'array',
        'shipping_default_charge' => 'float',
    ];
}
