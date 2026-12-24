<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\product_warehouse;
use App\Services\StorefrontV1DemoDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StorefrontV1CatalogController extends Controller
{
    protected function demoService(): StorefrontV1DemoDataService
    {
        return app(StorefrontV1DemoDataService::class);
    }

    protected function activeThemeId(): string
    {
        return $this->demoService()->effectiveThemeId(store_active_theme());
    }

    public function products(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'category' => ['nullable', 'string', 'max:120'],
            'category_slug' => ['nullable', 'string', 'max:120'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:popular,price_asc,price_desc,newest'],
            'on_sale' => ['nullable'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);

        if (empty($filters['category_id'])) {
            $catSlug = $filters['category_slug'] ?? $filters['category'] ?? null;
            if (! empty($catSlug)) {
                $cat = $this->findCategoryBySlug((string) $catSlug);
                if ($cat) {
                    $filters['category_id'] = (int) $cat->id;
                }
            }
        }

        if ($this->demoService()->isPreviewMode()) {
            return response()->json($this->demoService()->products($this->activeThemeId(), $filters));
        }

        return $this->productListing($filters);
    }

    public function productsByCategory(Request $request, string $slug): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:popular,price_asc,price_desc,newest'],
            'on_sale' => ['nullable'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);

        if ($this->demoService()->isPreviewMode()) {
            $res = $this->demoService()->productsByCategory($this->activeThemeId(), $slug, $filters);
            abort_if($res === null, 404);

            return response()->json($res);
        }

        $category = $this->findCategoryBySlug($slug);
        abort_if($category === null, 404);

        $filters['category_id'] = (int) $category->id;

        return $this->productListing($filters);
    }

    protected function findCategoryBySlug(string $slug): ?Category
    {
        $cleanSlug = strtolower(trim($slug));
        if ($cleanSlug === '') {
            return null;
        }

        $extractedId = $this->extractId($cleanSlug);
        if ($extractedId !== null) {
            $byId = Category::whereNull('deleted_at')->find($extractedId);
            if ($byId) {
                return $byId;
            }
        }

        return Category::whereNull('deleted_at')->get()->first(function ($c) use ($cleanSlug) {
            return strtolower((string) Str::slug($c->name)) === $cleanSlug
                || strtolower((string) $c->code) === $cleanSlug
                || strtolower(trim((string) $c->name)) === str_replace('-', ' ', $cleanSlug);
        });
    }

    public function product(string $slug): JsonResponse
    {
        if ($this->demoService()->isPreviewMode()) {
            $demoProduct = $this->demoService()->productBySlug($this->activeThemeId(), $slug);
            abort_if($demoProduct === null, 404);

            return response()->json(['data' => $demoProduct]);
        }

        $id = $this->extractId($slug);

        $product = Product::query()
            ->with([
                'category',
                'brand',
                'unit',
                'images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'variants' => fn ($q) => $q->orderBy('id'),
            ])
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->where('hide_from_online_store', 0)
            ->where(function ($q) use ($id, $slug) {
                if ($id !== null) {
                    $q->where('id', $id);
                } else {
                    $q->where('code', $slug);
                }
            })
            ->firstOrFail();

        $s = store_settings();
        $this->attachStock(collect([$product]), $s->default_warehouse_id);

        return response()->json([
            'data' => $this->formatProduct($product),
        ]);
    }

    public function categories(): JsonResponse
    {
        if ($this->demoService()->isPreviewMode()) {
            return response()->json([
                'data' => $this->demoService()->categories($this->activeThemeId()),
            ]);
        }

        $categories = Category::whereNull('deleted_at')->orderBy('name')->get();

        return response()->json([
            'data' => $categories->map(fn ($c) => $this->formatCategory($c))->values()->all(),
        ]);
    }

    public function brands(): JsonResponse
    {
        if ($this->demoService()->isPreviewMode()) {
            return response()->json([
                'data' => $this->demoService()->brands($this->activeThemeId()),
            ]);
        }

        $brands = Brand::whereNull('deleted_at')->orderBy('name')->get();

        return response()->json([
            'data' => $brands->map(fn ($b) => [
                'id' => (int) $b->id,
                'name' => (string) $b->name,
                'slug' => Str::slug($b->name) ?: (string) $b->id,
                'image_url' => ! empty($b->image) ? asset('images/brands/'.$b->image) : null,
            ])->values()->all(),
        ]);
    }

    public function discounts(): JsonResponse
    {
        if ($this->demoService()->isPreviewMode()) {
            return response()->json([
                'data' => $this->demoService()->discounts($this->activeThemeId()),
            ]);
        }

        return response()->json(['data' => []]);
    }

    public function offers(): JsonResponse
    {
        if ($this->demoService()->isPreviewMode()) {
            return response()->json([
                'data' => $this->demoService()->offers($this->activeThemeId()),
            ]);
        }

        $s = store_settings();
        $discounted = Product::query()
            ->with(['category', 'brand', 'unit', 'images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'variants' => fn ($q) => $q->orderBy('id')])
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->where('hide_from_online_store', 0)
            ->where('discount', '>', 0)
            ->orderByDesc('id')
            ->take(12)
            ->get();

        if ($discounted->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $this->attachStock($discounted, $s->default_warehouse_id);
        $formatted = $discounted->map(fn ($p) => $this->formatProduct($p))->values()->all();

        return response()->json([
            'data' => [[
                'id' => 1,
                'title' => 'Special Store Offers',
                'slug' => 'special-store-offers',
                'excerpt' => 'Save on selected discounted products across the store.',
                'banner_image_url' => $formatted[0]['image_url'] ?? null,
                'outlet_label' => 'Online Store',
                'starts_at' => null,
                'ends_at' => null,
                'content_html' => '<p>Browse all currently discounted products available for online order.</p>',
                'products_heading' => 'Discounted Products',
                'products_subheading' => 'Limited-time price reductions.',
                'products' => $formatted,
            ]],
        ]);
    }

    public function offer(string $slug): JsonResponse
    {
        if ($this->demoService()->isPreviewMode()) {
            $offer = $this->demoService()->offerBySlug($this->activeThemeId(), $slug);
            abort_if($offer === null, 404);

            return response()->json(['data' => $offer]);
        }

        $offers = $this->offers()->getData(true)['data'] ?? [];
        $matched = collect($offers)->first(fn ($o) => ($o['slug'] ?? '') === $slug || (string) ($o['id'] ?? '') === $slug);
        abort_if($matched === null, 404);

        return response()->json(['data' => $matched]);
    }

    protected function productListing(array $filters): JsonResponse
    {
        $s = store_settings();
        $perPage = (int) ($filters['per_page'] ?? 16);

        $query = Product::query()
            ->with([
                'category',
                'brand',
                'unit',
                'images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'variants' => fn ($q) => $q->orderBy('id'),
            ])
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->where('hide_from_online_store', 0);

        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('note', 'like', "%{$term}%");
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['brand_id'])) {
            $query->where('brand_id', (int) $filters['brand_id']);
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        if (! empty($filters['on_sale'])) {
            $query->where('discount', '>', 0);
        }

        $sort = $filters['sort'] ?? 'popular';
        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($sort === 'newest') {
            $query->orderBy('id', 'desc');
        } else {
            $query->orderBy('is_featured', 'desc')->orderBy('id', 'desc');
        }

        $priceStats = (clone $query)->selectRaw('MIN(price) as min_price, MAX(price) as max_price')->first();
        $minPrice = $priceStats && $priceStats->min_price !== null ? (float) $priceStats->min_price : 0.0;
        $maxPrice = $priceStats && $priceStats->max_price !== null ? (float) $priceStats->max_price : 0.0;

        $paginator = $query->paginate($perPage);
        $collection = $paginator->getCollection();
        $this->attachStock($collection, $s->default_warehouse_id);

        return response()->json([
            'data' => $collection->map(fn ($p) => $this->formatProduct($p))->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'price_range' => [
                    'min' => $minPrice,
                    'max' => max($minPrice, $maxPrice),
                ],
            ],
        ]);
    }

    protected function formatCategory(Category $c): array
    {
        return [
            'id' => (int) $c->id,
            'name' => (string) $c->name,
            'slug' => (Str::slug($c->name) ?: 'category').'-'.$c->id,
            'parent_id' => (int) ($c->parent_id ?? 0),
            'description' => null,
            'image_url' => ! empty($c->image) ? asset('images/categories/'.$c->image) : null,
        ];
    }

    protected function formatProduct(Product $p): array
    {
        $rawGallery = method_exists($p, 'productGalleryFilenames')
            ? $p->productGalleryFilenames()
            : collect($p->images ?? [])->map(fn ($img) => trim((string) ($img->image_path ?? $img->image ?? '')))->filter()->values()->all();

        $realFilenames = collect($rawGallery)
            ->map(fn ($path) => ltrim((string) $path, '/'))
            ->filter(fn ($path) => $path !== '' && basename($path) !== 'no-image.png' && is_file(public_path('images/products/'.$path)))
            ->unique()
            ->values();

        $buildProductImageUrl = static function (string $path): string {
            $segments = array_map('rawurlencode', explode('/', ltrim($path, '/')));

            return asset('images/products/'.implode('/', $segments));
        };

        $fn = method_exists($p, 'primaryProductImageFilename') ? $p->primaryProductImageFilename() : ($p->image ?? null);
        $cleanFn = $fn ? ltrim((string) $fn, '/') : '';
        $primaryFn = ($cleanFn !== '' && basename($cleanFn) !== 'no-image.png' && is_file(public_path('images/products/'.$cleanFn)))
            ? $cleanFn
            : ($realFilenames->first() ?? 'no-image.png');
        $primaryImg = $buildProductImageUrl($primaryFn);

        $images = $realFilenames->isNotEmpty()
            ? $realFilenames->map($buildProductImageUrl)->values()->all()
            : [$primaryImg];

        $pd = method_exists($p, 'computeFinalPrice') ? $p->computeFinalPrice() : ['final' => (float) $p->price, 'base' => (float) $p->price];
        $selling = (float) ($pd['final'] ?? $p->price ?? 0);
        $base = (float) ($pd['base'] ?? $p->price ?? $selling);
        $hasDiscount = $base > $selling && $selling > 0;

        $variations = collect($p->variants ?? [])->map(function ($v) use ($primaryImg) {
            return [
                'id' => (int) $v->id,
                'option_name' => 'Variant',
                'value' => (string) ($v->name ?? ''),
                'sku' => (string) ($v->code ?? ''),
                'selling_price' => (float) ($v->price ?? 0),
                'qty_available' => (float) ($v->stock ?? $v->qty ?? 0),
                'image_url' => $primaryImg,
                'images' => [$primaryImg],
            ];
        })->values()->all();

        $slug = (Str::slug($p->name) ?: 'product').'-'.$p->id;

        return [
            'product_id' => (int) $p->id,
            'variation_id' => ! empty($variations) ? (int) $variations[0]['id'] : (int) $p->id,
            'slug' => $slug,
            'name' => (string) $p->name,
            'sku' => (string) ($p->code ?? ''),
            'image_url' => $primaryImg,
            'short_description' => Str::limit(strip_tags((string) ($p->note ?? '')), 140),
            'description' => (string) ($p->note ?? ''),
            'brand_id' => (int) ($p->brand_id ?? 0),
            'brand' => $p->brand ? [
                'id' => (int) $p->brand->id,
                'name' => (string) $p->brand->name,
                'slug' => Str::slug($p->brand->name) ?: (string) $p->brand->id,
            ] : null,
            'category_id' => (int) ($p->category_id ?? 0),
            'category' => $p->category ? $this->formatCategory($p->category) : null,
            'selling_price' => $selling,
            'compare_at_price' => $hasDiscount ? $base : null,
            'promotion' => [
                'active' => $hasDiscount,
                'discount_type' => (int) ($p->discount_method ?? 1) === 1 ? 'percentage' : 'fixed',
                'discount_amount' => $hasDiscount ? (float) ($p->discount ?? 0) : null,
                'campaign_name' => $hasDiscount ? 'Offer' : null,
            ],
            'qty_available' => (float) ($p->stock ?? 0),
            'unit' => (string) (optional($p->unit)->ShortName ?? 'pc'),
            'enable_stock' => true,
            'type' => ! empty($variations) ? 'variable' : 'single',
            'images' => $images,
            'variations' => $variations,
        ];
    }

    protected function attachStock($products, ?int $warehouseId): void
    {
        if ($products->isEmpty()) {
            return;
        }
        $ids = $products->pluck('id')->all();
        $rows = product_warehouse::query()
            ->whereIn('product_id', $ids)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('product_id');

        foreach ($products as $p) {
            $pRows = $rows->get($p->id, collect());
            $p->stock = (float) $pRows->sum('qte');
            if ($p->variants) {
                foreach ($p->variants as $v) {
                    $vRow = $pRows->firstWhere('product_variant_id', $v->id);
                    $v->stock = $vRow ? (float) $vRow->qte : (float) ($v->qty ?? 0);
                }
            }
        }
    }

    protected function extractId(string $slug): ?int
    {
        if (is_numeric($slug)) {
            return (int) $slug;
        }
        if (preg_match('/-(\d+)$/', $slug, $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
