<?php

namespace App\Services;

use App\Models\Category;
use App\Models\EcommerceCmsThemeConfig;
use App\Models\StoreBanner;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StorefrontV1ThemeService
{
    public const THEMES = [
        'theme-a' => [
            'id' => 'theme-a',
            'name' => 'Organic & Natural (Theme A)',
            'variant' => 'theme-a',
            'description' => 'Warm organic storefront with deep teal navigation and orange accents.',
            'font_family' => 'Inter, sans-serif',
            'palette' => [
                'page' => '#f4f3ef',
                'surface' => '#ffffff',
                'surface_soft' => '#efeee9',
                'ink' => '#202722',
                'muted' => '#6d746f',
                'line' => '#e2e1dc',
                'primary' => '#b64d06',
                'primary_ink' => '#ffffff',
                'secondary' => '#153d32',
                'secondary_ink' => '#ffffff',
                'nav' => '#153d32',
                'nav_ink' => '#ffffff',
            ],
        ],
        'theme-b' => [
            'id' => 'theme-b',
            'name' => 'Fresh Grocery (Theme B)',
            'variant' => 'theme-b',
            'description' => 'Vibrant emerald and yellow fresh grocery layout.',
            'font_family' => 'Inter, sans-serif',
            'palette' => [
                'page' => '#f0faf3',
                'surface' => '#ffffff',
                'surface_soft' => '#e4f4e9',
                'ink' => '#192c3b',
                'muted' => '#687984',
                'line' => '#dcebe0',
                'primary' => '#087744',
                'primary_ink' => '#ffffff',
                'secondary' => '#ffc20e',
                'secondary_ink' => '#183124',
                'nav' => '#ffffff',
                'nav_ink' => '#192c3b',
            ],
        ],
        'theme-c' => [
            'id' => 'theme-c',
            'name' => 'Tech & Electronics (Theme C)',
            'variant' => 'theme-c',
            'description' => 'High-contrast electronics and gadget storefront.',
            'font_family' => 'Inter, sans-serif',
            'palette' => [
                'page' => '#f2f4f8',
                'surface' => '#ffffff',
                'surface_soft' => '#eef1f6',
                'ink' => '#111827',
                'muted' => '#6b7280',
                'line' => '#e5e7eb',
                'primary' => '#ef4a23',
                'primary_ink' => '#ffffff',
                'secondary' => '#3749bb',
                'secondary_ink' => '#ffffff',
                'nav' => '#081621',
                'nav_ink' => '#ffffff',
            ],
        ],
        'theme-d' => [
            'id' => 'theme-d',
            'name' => 'Luxury & Minimal (Theme D)',
            'variant' => 'theme-d',
            'description' => 'Editorial luxury storefront with black & gold accents.',
            'font_family' => 'Inter, sans-serif',
            'palette' => [
                'page' => '#ffffff',
                'surface' => '#ffffff',
                'surface_soft' => '#f7f7f7',
                'ink' => '#111111',
                'muted' => '#6b7280',
                'line' => '#e5e7eb',
                'primary' => '#b5945b',
                'primary_ink' => '#ffffff',
                'secondary' => '#111111',
                'secondary_ink' => '#ffffff',
                'nav' => '#000000',
                'nav_ink' => '#ffffff',
            ],
        ],
        'theme-e' => [
            'id' => 'theme-e',
            'name' => 'Editorial Luxury (Theme E)',
            'variant' => 'theme-e',
            'description' => 'High-end minimalist fashion & lifestyle storefront with bento hero and editorial category sliders.',
            'font_family' => 'Plus Jakarta Sans, Inter, sans-serif',
            'palette' => [
                'page' => '#ffffff',
                'surface' => '#ffffff',
                'surface_soft' => '#f5f5f5',
                'ink' => '#1d1d1f',
                'muted' => '#6e6e73',
                'line' => '#e5e7eb',
                'primary' => '#1d1d1f',
                'primary_ink' => '#ffffff',
                'secondary' => '#121212',
                'secondary_ink' => '#ffffff',
                'nav' => '#ffffff',
                'nav_ink' => '#1d1d1f',
            ],
        ],
    ];

    public function publicConfiguration(): array
    {
        $s = store_settings();
        $tenant = TenantConnectionManager::getTenant();
        $demoService = app(StorefrontV1DemoDataService::class);
        $isPreview = $demoService->isPreviewMode();

        $activeId = store_active_theme($s);
        if ($activeId === 'modern') {
            $activeId = 'theme-d';
        }
        $configuredActiveId = $activeId;
        $activeId = $demoService->effectiveThemeId($activeId);

        $activeTheme = $this->resolveThemeConfig($activeId, $s);

        $themes = array_values(array_map(
            fn (array $t) => $this->resolveThemeConfig($t['id'], $s),
            self::THEMES
        ));

        $previewThemeOverride = trim((string) request()->query('preview_theme', request()->header('X-Preview-Theme', '')));
        $isDifferentThemePreview = $previewThemeOverride !== '' && $previewThemeOverride !== $configuredActiveId;

        $bannerQuery = StoreBanner::query()->where('active', true);
        if (Schema::hasColumn('store_banners', 'sort_order')) {
            $bannerQuery->orderBy('sort_order');
        }
        $banners = $isDifferentThemePreview ? collect() : $bannerQuery->orderBy('id')->get();

        $dbMainBanners = $banners->whereIn('position', ['hero', 'top_left', 'center'])->map(fn ($b) => [
            'image_path' => (string) ($b->image ?? ''),
            'image_url' => $b->image ? $this->assetUrl($b->image) : null,
            'title' => (string) ($b->title ?? ''),
            'subtitle' => (string) ($b->subtitle ?? ''),
            'badge' => (string) ($b->badge ?? ''),
            'link' => ! empty($b->link) ? (string) $b->link : '/shop',
        ])->values()->all();

        $dbSideBanners = $banners->where('position', 'top_right')->map(fn ($b) => [
            'image_path' => (string) ($b->image ?? ''),
            'image_url' => $b->image ? $this->assetUrl($b->image) : null,
            'title' => (string) ($b->title ?? ''),
            'subtitle' => (string) ($b->subtitle ?? ''),
            'badge' => (string) ($b->badge ?? ''),
            'link' => ! empty($b->link) ? (string) $b->link : '/offers',
        ])->values()->all();

        if (! empty($dbMainBanners)) {
            $mainBanners = $dbMainBanners;
        } elseif ($isPreview) {
            $demoBanners = $demoService->heroBanners($activeId);
            $mainBanners = array_values((array) ($demoBanners['main'] ?? []));
        } else {
            $heroImg = ! empty($s->hero_image_path) ? $s->hero_image_path : 'images/store/demo/hero-main.svg';
            $mainBanners = [[
                'image_path' => (string) $heroImg,
                'image_url' => $this->assetUrl($heroImg),
                'title' => (string) ($s->hero_title ?: 'Pure & Fresh Essentials'),
                'subtitle' => (string) ($s->hero_subtitle ?: 'Handpicked quality products delivered directly to your doorstep.'),
                'badge' => '100% Authentic',
                'link' => '/shop',
            ]];
        }

        if (! empty($dbSideBanners)) {
            $sideBanners = $dbSideBanners;
        } elseif ($isPreview) {
            $demoBanners = $demoService->heroBanners($activeId);
            $sideBanners = array_values((array) ($demoBanners['side'] ?? []));
        } else {
            $sideBanners = [[
                'image_path' => 'images/store/demo/hero-side.svg',
                'image_url' => asset('images/store/demo/hero-side.svg'),
                'title' => 'Exclusive Combo Deals',
                'subtitle' => 'Use code WELCOME10 at checkout',
                'badge' => 'Save 25%',
                'link' => '/shop?on_sale=1',
            ]];
        }

        $socialLinks = collect($s->social_links ?? [])->map(function ($item, $key) {
            if (is_array($item)) {
                return [
                    'platform' => strtolower((string) ($item['platform'] ?? 'facebook')),
                    'url' => (string) ($item['url'] ?? '#'),
                ];
            }

            return ['platform' => strtolower((string) $key), 'url' => (string) $item];
        })->values()->all();

        $phone = (string) ($s->contact_phone ?? '');

        $themeConfigRow = Schema::hasTable('ecommerce_cms_theme_configs')
            ? EcommerceCmsThemeConfig::where('theme_key', $activeId)->first()
            : null;
        $layoutCfg = is_array($themeConfigRow?->layout_config) ? $themeConfigRow->layout_config : [];
        $homeCfg = is_array($layoutCfg['home'] ?? null) ? $layoutCfg['home'] : [];
        $headerCfg = is_array($layoutCfg['header'] ?? null) ? $layoutCfg['header'] : [];
        $footerCfg = is_array($layoutCfg['footer'] ?? null) ? $layoutCfg['footer'] : [];

        $heroStyle = 'bento';
        $candidateStyle = $homeCfg['hero_style'] ?? 'bento';
        if (in_array($candidateStyle, ['bento', 'slider_split'], true)) {
            $heroStyle = $candidateStyle;
        }

        $validCardStyles = ['auto', 'theme-a', 'theme-b', 'theme-c', 'theme-d', 'theme-e'];
        $candidateCardStyle = (string) ($homeCfg['product_card_style'] ?? 'auto');
        $productCardStyle = in_array($candidateCardStyle, $validCardStyles, true) ? $candidateCardStyle : 'auto';
        $resolvedCardStyle = $productCardStyle === 'auto' ? $activeId : $productCardStyle;

        $headerLinks = collect($headerCfg['links'] ?? [])
            ->filter(fn ($item) => is_array($item) && ! empty(trim((string) ($item['label'] ?? ''))))
            ->map(fn ($item) => [
                'label' => trim((string) $item['label']),
                'url' => trim((string) ($item['url'] ?? '/shop')) ?: '/shop',
                'external' => (bool) ($item['external'] ?? false),
            ])
            ->values()
            ->all();

        return [
            'active_theme' => $activeTheme,
            'themes' => $themes,
            'store' => [
                'business_id' => $tenant ? (int) $tenant->id : 1,
                'site_name' => $s->store_name ?: ($tenant->name ?? 'Store'),
                'default_locale' => $s->language ?: 'en',
                'currency_code' => $s->currency_code ?: '৳',
                'header' => [
                    'announcement_left' => $s->topbar_text_left ?: '',
                    'announcement_right' => $s->topbar_text_right ?: '',
                    'logo_url' => $activeTheme['logo_url'],
                    'links' => $headerLinks,
                ],
                'footer' => $this->buildFooter($s, $tenant, $socialLinks, $phone, $footerCfg),
                'home_config' => [
                    'show_hero' => array_key_exists('show_hero', $homeCfg) ? (bool) $homeCfg['show_hero'] : true,
                    'show_categories' => array_key_exists('show_categories', $homeCfg) ? (bool) $homeCfg['show_categories'] : true,
                    'category_ids' => array_values(array_filter(array_map('intval', (array) ($homeCfg['category_ids'] ?? [])))),
                    'show_brands' => array_key_exists('show_brands', $homeCfg) ? (bool) $homeCfg['show_brands'] : true,
                    'brands_eyebrow' => trim((string) ($homeCfg['brands_eyebrow'] ?? '')) ?: 'Curated Houses',
                    'brands_title' => trim((string) ($homeCfg['brands_title'] ?? '')) ?: 'Our Brands',
                    'brands_cta_label' => trim((string) ($homeCfg['brands_cta_label'] ?? '')) ?: 'Explore All',
                    'brands_cta_url' => trim((string) ($homeCfg['brands_cta_url'] ?? '')) ?: '/shop',
                    'brands_tagline' => trim((string) ($homeCfg['brands_tagline'] ?? '')) ?: 'Official Collection',
                    'product_card_style' => $productCardStyle,
                    'resolved_product_card_style' => $resolvedCardStyle,
                ],
                'hero_banners' => [
                    'enabled' => true,
                    'style' => $heroStyle,
                    'main' => $mainBanners,
                    'side' => $sideBanners,
                ],
                'contact_page' => [
                    'email' => $s->contact_email ?: '',
                    'phone' => $phone,
                    'address' => $s->contact_address ?: '',
                    'hours' => $s->contact_hours ?: '',
                    'map_url' => $s->contact_map_url ?: '',
                ],
                'checkout' => [
                    'payment_methods' => [
                        ['code' => 'cash_on_delivery', 'label' => 'Cash On Delivery'],
                    ],
                    'shipping' => [
                        'default_charge' => (float) ($s->shipping_default_charge ?? 0),
                        'district_charges' => $s->shipping_district_charges ?? (object) [],
                    ],
                ],
                'whatsapp' => [
                    'enabled' => $phone !== '',
                    'phone' => preg_replace('/[^0-9]/', '', $phone),
                    'message' => $s->whatsapp_message ?: '',
                    'call_enabled' => $phone !== '',
                    'call_phone' => $phone,
                    'call_label' => 'Call For Order',
                ],
            ],
            'tracking' => [
                'meta_pixel_id' => ($s->meta_pixel_enabled ?? true) ? ($s->meta_pixel_id ?: null) : null,
                'gtm_id' => ($s->gtm_enabled ?? true) ? ($s->gtm_id ?: null) : null,
                'ga4_id' => ($s->ga4_enabled ?? true) ? ($s->ga4_id ?: null) : null,
                'google_site_verification' => $s->google_site_verification ?: null,
            ],
        ];
    }

    public function layout(string $themeId, string $page): array
    {
        $demoService = app(StorefrontV1DemoDataService::class);
        $isPreview = $demoService->isPreviewMode();

        $defaults = $this->defaultLayoutsForTheme($themeId);
        $configuredLayouts = null;
        if (Schema::hasTable('ecommerce_cms_theme_configs')) {
            $row = EcommerceCmsThemeConfig::where('theme_key', $themeId)->first();
            $configuredLayouts = is_array($row?->layout_config) ? $row->layout_config : null;
        }

        $pageLayout = ($configuredLayouts && isset($configuredLayouts[$page]) && is_array($configuredLayouts[$page]))
            ? $configuredLayouts[$page]
            : ($defaults[$page] ?? ['template_id' => "{$themeId}.{$page}", 'sections' => []]);

        if ($isPreview) {
            $categoryList = array_slice($demoService->categories($themeId), 0, 12);
        } else {
            $categories = Category::whereNull('deleted_at')->orderBy('name')->take(12)->get();
            $categoryList = $categories->map(fn ($c) => [
                'id' => (int) $c->id,
                'name' => (string) $c->name,
                'slug' => (Str::slug($c->name) ?: 'category').'-'.$c->id,
                'parent_id' => (int) ($c->parent_id ?? 0),
            ])->values()->all();
        }

        return [
            'theme_id' => $themeId,
            'page' => $page,
            'template_id' => (string) ($pageLayout['template_id'] ?? "{$themeId}.{$page}"),
            'sections' => array_values((array) ($pageLayout['sections'] ?? [])),
            'layout' => $pageLayout,
            'categories' => $categoryList,
        ];
    }

    public function resolveThemeConfig(string $themeId, ?StoreSetting $s = null): array
    {
        $s = $s ?: store_settings();
        $base = self::THEMES[$themeId] ?? self::THEMES['theme-a'];

        $logoUrl = $this->assetUrl($s->logo_path) ?: asset('images/logo-default.png');
        $faviconUrl = $this->assetUrl($s->favicon_path) ?: asset('images/favicon.ico');

        $row = null;
        if (Schema::hasTable('ecommerce_cms_theme_configs')) {
            $row = EcommerceCmsThemeConfig::where('theme_key', $themeId)->first();
        }

        $previewThemeOverride = trim((string) request()->query('preview_theme', request()->header('X-Preview-Theme', '')));
        $isExplicitThemePreview = $previewThemeOverride !== '' && $previewThemeOverride === $themeId;

        if ($row && ! $isExplicitThemePreview) {
            $base['font_family'] = $row->font_family ?: $base['font_family'];
            if (is_array($row->palette)) {
                foreach ($base['palette'] as $token => $defaultHex) {
                    $val = trim((string) ($row->palette[$token] ?? ''));
                    if ($this->isValidHexColor($val)) {
                        $base['palette'][$token] = $val;
                    }
                }
            }
            if (! empty($row->logo_path)) {
                $logoUrl = $this->assetUrl($row->logo_path) ?: $logoUrl;
            }
            if (! empty($row->favicon_path)) {
                $faviconUrl = $this->assetUrl($row->favicon_path) ?: $faviconUrl;
            }
        } elseif (! $isExplicitThemePreview) {
            if (! empty($s->font_family)) {
                $base['font_family'] = $s->font_family;
            }
            $base['palette'] = $this->applyStoreColorOverrides($base['palette'], $s, $themeId);
        }

        $base['logo_url'] = $logoUrl;
        $base['favicon_url'] = $faviconUrl;

        return $base;
    }

    public function defaultLayoutsForTheme(string $themeId): array
    {
        $shared = [
            'cart' => ['template_id' => 'shared.cart', 'sections' => []],
            'checkout' => ['template_id' => 'shared.checkout', 'sections' => []],
            'login' => ['template_id' => 'shared.login', 'sections' => []],
            'register' => ['template_id' => 'shared.register', 'sections' => []],
            'content' => ['template_id' => 'shared.legal-content', 'sections' => ['title', 'body']],
        ];

        return array_merge([
            'home' => [
                'template_id' => "{$themeId}.home",
                'hero_style' => 'bento',
                'product_card_style' => 'auto',
                'show_hero' => true,
                'show_categories' => true,
                'show_brands' => true,
                'brands_eyebrow' => 'Curated Houses',
                'brands_title' => 'Our Brands',
                'brands_cta_label' => 'Explore All',
                'brands_cta_url' => '/shop',
                'sections' => ['hero', 'featured-categories', 'featured-products', 'deals', 'category-shelves', 'brands'],
            ],
            'header' => ['links' => []],
            'footer' => [
                'columns' => [],
                'payment_methods' => ['Cash on Delivery', 'bKash', 'Nagad', 'VISA', 'Mastercard'],
                'copyright_text' => '',
            ],
            'shop' => ['template_id' => "{$themeId}.category", 'sections' => ['collection-heading', 'category-rail', 'filters', 'product-grid']],
            'category' => ['template_id' => "{$themeId}.category", 'sections' => ['category-heading', 'category-rail', 'filters', 'product-grid']],
            'product' => ['template_id' => "{$themeId}.product", 'sections' => ['breadcrumbs', 'product-summary', 'details', 'related-products']],
            'contact' => ['template_id' => "{$themeId}.contact", 'sections' => ['contact-heading', 'contact-methods', 'store-note']],
            'about' => ['template_id' => "{$themeId}.about", 'sections' => ['intro', 'our-approach', 'featured-shelves']],
        ], $shared);
    }

    protected function buildFooter(StoreSetting $s, $tenant, array $socialLinks, string $phone, array $footerCfg = []): array
    {
        $siteName = $s->store_name ?: ($tenant->name ?? 'Store');
        $description = $s->footer_text ?: ($s->seo_meta_description ?: "Welcome to {$siteName}. Quality products delivered to your doorstep.");

        $categories = Category::whereNull('deleted_at')->orderBy('name')->take(5)->get();
        $shopByItems = $categories->map(fn ($c) => [
            'type' => 'link',
            'label' => (string) $c->name,
            'url' => '/category/'.((Str::slug($c->name) ?: 'category').'-'.$c->id),
            'icon' => 'none',
        ])->values()->all();

        if (empty($shopByItems)) {
            $shopByItems[] = ['type' => 'link', 'label' => 'All Products', 'url' => '/shop', 'icon' => 'none'];
        }

        $contactItems = [];
        if (! empty($s->contact_address)) {
            $contactItems[] = ['type' => 'text', 'label' => (string) $s->contact_address, 'icon' => 'map-pin'];
        }
        if ($phone !== '') {
            $contactItems[] = ['type' => 'text', 'label' => $phone, 'icon' => 'phone'];
        }
        if (! empty($s->contact_email)) {
            $contactItems[] = ['type' => 'text', 'label' => (string) $s->contact_email, 'icon' => 'mail'];
        }
        if (! empty($s->contact_hours)) {
            $contactItems[] = ['type' => 'text', 'label' => (string) $s->contact_hours, 'icon' => 'clock'];
        }

        $defaultColumns = [
            [
                'title' => 'Information',
                'items' => [
                    ['type' => 'link', 'label' => 'About Us', 'url' => '/pages/about-us', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'Contact Us', 'url' => '/contact', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'Privacy Policy', 'url' => '/pages/privacy-policy', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'Terms & Conditions', 'url' => '/pages/terms', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'Refund Policy', 'url' => '/pages/refund-policy', 'icon' => 'none'],
                ],
            ],
            [
                'title' => 'Shop By',
                'items' => $shopByItems,
            ],
            [
                'title' => 'Support',
                'items' => [
                    ['type' => 'link', 'label' => 'Track Order', 'url' => '/account/orders', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'My Account', 'url' => '/account', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'Shopping Cart', 'url' => '/cart', 'icon' => 'none'],
                    ['type' => 'link', 'label' => 'FAQ', 'url' => '/pages/faq', 'icon' => 'none'],
                ],
            ],
            [
                'title' => 'Contact Us',
                'items' => $contactItems ?: [
                    ['type' => 'link', 'label' => 'Contact Support', 'url' => '/contact', 'icon' => 'none'],
                ],
            ],
        ];

        $customColumns = collect($footerCfg['columns'] ?? [])
            ->filter(fn ($col) => is_array($col) && ! empty(trim((string) ($col['title'] ?? ''))))
            ->map(function ($col) {
                $items = collect($col['items'] ?? [])
                    ->filter(fn ($it) => is_array($it) && ! empty(trim((string) ($it['label'] ?? ''))))
                    ->map(fn ($it) => [
                        'type' => 'link',
                        'label' => trim((string) $it['label']),
                        'url' => trim((string) ($it['url'] ?? '/')) ?: '/',
                        'icon' => 'none',
                    ])
                    ->values()
                    ->all();

                return [
                    'title' => trim((string) $col['title']),
                    'items' => $items,
                ];
            })
            ->filter(fn ($col) => ! empty($col['items']))
            ->values()
            ->all();

        $paymentMethods = array_key_exists('payment_methods', $footerCfg) && is_array($footerCfg['payment_methods'])
            ? array_values(array_filter(array_map(fn ($m) => trim((string) $m), $footerCfg['payment_methods'])))
            : ['Cash on Delivery', 'bKash', 'Nagad', 'VISA', 'Mastercard'];

        $rawCopyright = trim((string) ($footerCfg['copyright_text'] ?? ''));
        $copyright = $rawCopyright !== ''
            ? str_replace(['{year}', '{site_name}'], [date('Y'), $siteName], $rawCopyright)
            : '© '.date('Y').' '.$siteName.'. All rights reserved.';

        return [
            'description' => $description,
            'about_text' => $description,
            'address' => (string) ($s->contact_address ?? ''),
            'phone' => $phone,
            'email' => (string) ($s->contact_email ?? ''),
            'copyright' => $copyright,
            'payment_methods' => $paymentMethods,
            'social_links' => $socialLinks,
            'social_icon_color' => 'brand',
            'social_link_target' => 'new_tab',
            'columns' => ! empty($customColumns) ? $customColumns : $defaultColumns,
        ];
    }

    public function applyStoreColorOverrides(array $palette, StoreSetting $s, string $themeId = ''): array
    {
        // Theme E (Editorial Luxury / ILLIYEEN) uses a curated monochrome editorial palette;
        // customize it via per-theme CMS config rather than legacy Blade primary/secondary defaults.
        if ($themeId === 'theme-e') {
            return $palette;
        }

        $primary = is_string($s->primary_color) ? trim($s->primary_color) : '';
        if ($this->isValidHexColor($primary)) {
            $palette['primary'] = $primary;
            $palette['primary_ink'] = $this->contrastInk($primary);
        }

        $secondary = is_string($s->secondary_color) ? trim($s->secondary_color) : '';
        if ($this->isValidHexColor($secondary)) {
            $ink = $this->contrastInk($secondary);
            $palette['secondary'] = $secondary;
            $palette['secondary_ink'] = $ink;
            $palette['nav'] = $secondary;
            $palette['nav_ink'] = $ink;
        }

        return $palette;
    }

    protected function isValidHexColor(?string $color): bool
    {
        return is_string($color) && preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) === 1;
    }

    protected function contrastInk(string $hex): string
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.62 ? '#111827' : '#ffffff';
    }

    protected function assetUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return Str::startsWith($path, '/') ? url($path) : $path;
        }

        return asset($path);
    }
}
