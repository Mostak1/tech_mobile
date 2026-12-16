<?php

namespace App\Services;

use Illuminate\Support\Str;

class StorefrontV1DemoDataService
{
    /** @var array<string, array<string, mixed>> */
    protected static array $cache = [];

    public function isPreviewMode(): bool
    {
        $req = request();
        $param = $req->query('preview_mode', $req->header('X-Preview-Mode'));
        if ($param === '1' || $param === 'true') {
            return true;
        }
        if ($param === '0' || $param === 'false') {
            return false;
        }

        $tenant = TenantConnectionManager::getTenant();

        return $tenant !== null && ($tenant->store_mode ?? 'live') === 'preview';
    }

    public function effectiveThemeId(string $fallbackThemeId): string
    {
        $req = request();
        $override = trim((string) $req->query('preview_theme', $req->header('X-Preview-Theme', '')));
        if ($override !== '' && array_key_exists($override, StorefrontV1ThemeService::THEMES)) {
            return $override;
        }

        return array_key_exists($fallbackThemeId, StorefrontV1ThemeService::THEMES)
            ? $fallbackThemeId
            : 'theme-a';
    }

    /**
     * @return array<string, mixed>
     */
    public function loadThemeDemo(string $themeId): array
    {
        if (isset(self::$cache[$themeId])) {
            return self::$cache[$themeId];
        }

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $themeId) ?: 'theme-a';
        $path = resource_path("data/storefront-demos/{$safeId}.json");
        if (! is_file($path)) {
            $path = resource_path('data/storefront-demos/theme-a.json');
        }

        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        self::$cache[$themeId] = is_array($decoded) ? $decoded : [];

        return self::$cache[$themeId];
    }

    /**
     * @return array<string, mixed>
     */
    public function heroBanners(string $themeId): array
    {
        $data = $this->loadThemeDemo($themeId);

        return is_array($data['hero_banners'] ?? null)
            ? $data['hero_banners']
            : ['enabled' => true, 'main' => [], 'side' => []];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(string $themeId): array
    {
        $data = $this->loadThemeDemo($themeId);

        return array_values((array) ($data['categories'] ?? []));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function brands(string $themeId): array
    {
        $data = $this->loadThemeDemo($themeId);

        return array_values((array) ($data['brands'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function products(string $themeId, array $filters = []): array
    {
        $data = $this->loadThemeDemo($themeId);
        $items = collect((array) ($data['products'] ?? []));

        if (! empty($filters['q'])) {
            $term = mb_strtolower(trim((string) $filters['q']));
            $items = $items->filter(function (array $p) use ($term) {
                $haystack = mb_strtolower(
                    ($p['name'] ?? '').' '.
                    ($p['sku'] ?? '').' '.
                    ($p['short_description'] ?? '').' '.
                    ($p['category']['name'] ?? '').' '.
                    ($p['brand']['name'] ?? '')
                );

                return str_contains($haystack, $term);
            });
        }

        if (! empty($filters['category_id'])) {
            $catId = (int) $filters['category_id'];
            $items = $items->filter(fn (array $p) => (int) ($p['category_id'] ?? 0) === $catId);
        }

        if (! empty($filters['brand_id'])) {
            $brandId = (int) $filters['brand_id'];
            $items = $items->filter(fn (array $p) => (int) ($p['brand_id'] ?? 0) === $brandId);
        }

        if (isset($filters['min_price'])) {
            $min = (float) $filters['min_price'];
            $items = $items->filter(fn (array $p) => (float) ($p['selling_price'] ?? 0) >= $min);
        }

        if (isset($filters['max_price'])) {
            $max = (float) $filters['max_price'];
            $items = $items->filter(fn (array $p) => (float) ($p['selling_price'] ?? 0) <= $max);
        }

        if (! empty($filters['on_sale'])) {
            $items = $items->filter(fn (array $p) => ! empty($p['promotion']['active']));
        }

        $sort = $filters['sort'] ?? 'popular';
        if ($sort === 'price_asc') {
            $items = $items->sortBy('selling_price');
        } elseif ($sort === 'price_desc') {
            $items = $items->sortByDesc('selling_price');
        } elseif ($sort === 'newest') {
            $items = $items->sortByDesc('product_id');
        }

        $perPage = max(1, (int) ($filters['per_page'] ?? 16));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $paged = $items->slice(($page - 1) * $perPage, $perPage)->values()->all();

        return [
            'data' => $paged,
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, int>}|null
     */
    public function productsByCategory(string $themeId, string $slug, array $filters = []): ?array
    {
        $clean = strtolower(trim($slug));
        $categories = $this->categories($themeId);
        $matched = collect($categories)->first(function (array $c) use ($clean, $slug) {
            if (is_numeric($slug) && (int) $c['id'] === (int) $slug) {
                return true;
            }
            if (strtolower((string) ($c['slug'] ?? '')) === $clean) {
                return true;
            }

            return Str::slug((string) ($c['name'] ?? '')) === $clean;
        });

        if (! $matched) {
            return null;
        }

        $filters['category_id'] = (int) $matched['id'];

        return $this->products($themeId, $filters);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function productBySlug(string $themeId, string $slug): ?array
    {
        $clean = strtolower(trim($slug));
        $products = (array) ($this->loadThemeDemo($themeId)['products'] ?? []);

        foreach ($products as $p) {
            if (strtolower((string) ($p['slug'] ?? '')) === $clean) {
                return $p;
            }
            if (is_numeric($slug) && (int) ($p['product_id'] ?? 0) === (int) $slug) {
                return $p;
            }
            if (preg_match('/-(\d+)$/', $slug, $m) && (int) ($p['product_id'] ?? 0) === (int) $m[1]) {
                return $p;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function discounts(string $themeId): array
    {
        $products = collect((array) ($this->loadThemeDemo($themeId)['products'] ?? []))
            ->filter(fn (array $p) => ! empty($p['promotion']['active']))
            ->values()
            ->all();

        if (empty($products)) {
            return [];
        }

        return [
            [
                'id' => 1,
                'name' => 'Seasonal Curated Offer',
                'slug' => 'seasonal-curated-offer',
                'description' => 'Exclusive savings on selected signature items.',
                'discount_type' => 'percentage',
                'discount_amount' => 15,
                'products' => $products,
            ],
        ];
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, summary: array{average: float, total: int}}
     */
    public function reviewsForProduct(string $themeId, string $slug): array
    {
        $product = $this->productBySlug($themeId, $slug);
        $name = $product['name'] ?? 'this product';

        $reviews = [
            [
                'id' => 9001,
                'reviewer_name' => 'Tanvir Ahmed',
                'rating' => 5,
                'comment' => "Quality of {$name} exceeded my expectations. Packaging and delivery were super fast.",
                'images' => [],
                'created_at' => now()->subDays(4)->toDateTimeString(),
            ],
            [
                'id' => 9002,
                'reviewer_name' => 'Nusrat Jahan',
                'rating' => 5,
                'comment' => 'Authentic product and very neat finish. Will definitely order again.',
                'images' => [],
                'created_at' => now()->subDays(11)->toDateTimeString(),
            ],
        ];

        return [
            'data' => $reviews,
            'summary' => [
                'average' => 5.0,
                'total' => count($reviews),
            ],
        ];
    }
}
