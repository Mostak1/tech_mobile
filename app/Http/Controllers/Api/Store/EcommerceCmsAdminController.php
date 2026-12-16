<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\EcommerceCmsBlog;
use App\Models\EcommerceCmsBlogCategory;
use App\Models\EcommerceCmsPage;
use App\Models\EcommerceCoupon;
use App\Models\EcommerceProductReview;
use App\Models\MetaEventLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class EcommerceCmsAdminController extends Controller
{
    protected function authorizeCms(Request $request): void
    {
        $this->authorizeForUser($request->user('api'), 'manage', EcommerceCmsPage::class);
    }

    // ==================== PAGES ====================
    public function pagesIndex(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        return response()->json([
            'data' => EcommerceCmsPage::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function pagesStore(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:ecommerce_cms_pages,slug'],
            'content' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);
        $data['slug'] = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['title']);
        $page = EcommerceCmsPage::create($data);

        return response()->json(['data' => $page], 201);
    }

    public function pagesUpdate(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        $page = EcommerceCmsPage::findOrFail($id);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:ecommerce_cms_pages,slug,' . $page->id],
            'content' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);
        if (! empty($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }
        $page->update($data);

        return response()->json(['data' => $page->fresh()]);
    }

    public function pagesDestroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        EcommerceCmsPage::whereKey($id)->delete();

        return response()->json(['success' => true]);
    }

    public function seedDefaultPages(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        $overwriteEmpty = $request->boolean('overwrite_empty', true);
        $created = 0;
        $updated = 0;

        foreach (\App\Services\DefaultCmsPagesService::all() as $item) {
            $existing = EcommerceCmsPage::where('slug', $item['slug'])->first();
            if (! $existing) {
                EcommerceCmsPage::create($item);
                $created++;
            } elseif ($overwriteEmpty && trim(strip_tags((string) $existing->content)) === '') {
                $existing->update([
                    'content' => $item['content'],
                    'is_published' => true,
                ]);
                $updated++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Default pages ready ({$created} created, {$updated} updated).",
        ]);
    }

    // ==================== BLOG CATEGORIES ====================
    public function blogCategoriesIndex(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        return response()->json([
            'data' => EcommerceCmsBlogCategory::orderBy('name')->get(),
        ]);
    }

    public function blogCategoriesStore(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:ecommerce_cms_blog_categories,slug'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $cat = EcommerceCmsBlogCategory::create($data);

        return response()->json(['data' => $cat], 201);
    }

    public function blogCategoriesUpdate(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        $cat = EcommerceCmsBlogCategory::findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:ecommerce_cms_blog_categories,slug,' . $cat->id],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        if (! empty($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }
        $cat->update($data);

        return response()->json(['data' => $cat->fresh()]);
    }

    public function blogCategoriesDestroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        EcommerceCmsBlogCategory::whereKey($id)->delete();

        return response()->json(['success' => true]);
    }

    // ==================== BLOGS ====================
    public function blogsIndex(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        return response()->json([
            'data' => EcommerceCmsBlog::with('category')->orderByDesc('id')->get(),
        ]);
    }

    public function blogsStore(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        $data = $request->validate([
            'blog_category_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:160', 'unique:ecommerce_cms_blogs,slug'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'is_published' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $data['slug'] = ! empty($data['slug']) ? Str::slug($data['slug']) : (Str::slug($data['title']) . '-' . time());
        $data['published_at'] = ($data['is_published'] ?? true) ? now() : null;

        if ($request->hasFile('image')) {
            $dir = public_path('images/store/blogs');
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $name = Str::uuid() . '.' . strtolower($request->file('image')->getClientOriginalExtension());
            $request->file('image')->move($dir, $name);
            $data['image_path'] = 'images/store/blogs/' . $name;
        }
        unset($data['image']);

        $blog = EcommerceCmsBlog::create($data);

        return response()->json(['data' => $blog->load('category')], 201);
    }

    public function blogsUpdate(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        $blog = EcommerceCmsBlog::findOrFail($id);
        $data = $request->validate([
            'blog_category_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:160', 'unique:ecommerce_cms_blogs,slug,' . $blog->id],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'is_published' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            $dir = public_path('images/store/blogs');
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $name = Str::uuid() . '.' . strtolower($request->file('image')->getClientOriginalExtension());
            $request->file('image')->move($dir, $name);
            $data['image_path'] = 'images/store/blogs/' . $name;
        }
        unset($data['image']);

        $blog->update($data);

        return response()->json(['data' => $blog->fresh()->load('category')]);
    }

    public function blogsDestroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        EcommerceCmsBlog::whereKey($id)->delete();

        return response()->json(['success' => true]);
    }

    // ==================== COUPONS ====================
    public function couponsIndex(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        return response()->json([
            'data' => EcommerceCoupon::orderByDesc('id')->get(),
        ]);
    }

    public function couponsStore(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:ecommerce_coupons,code'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['code'] = strtoupper(trim($data['code']));
        $coupon = EcommerceCoupon::create($data);

        return response()->json(['data' => $coupon], 201);
    }

    public function couponsUpdate(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        $coupon = EcommerceCoupon::findOrFail($id);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:ecommerce_coupons,code,' . $coupon->id],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['code'] = strtoupper(trim($data['code']));
        $coupon->update($data);

        return response()->json(['data' => $coupon->fresh()]);
    }

    public function couponsDestroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        EcommerceCoupon::whereKey($id)->delete();

        return response()->json(['success' => true]);
    }

    // ==================== REVIEWS & META LOGS ====================
    public function reviewsIndex(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        return response()->json([
            'data' => EcommerceProductReview::orderByDesc('id')->take(100)->get(),
        ]);
    }

    public function reviewsToggleApprove(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        $review = EcommerceProductReview::findOrFail($id);
        $review->is_approved = ! $review->is_approved;
        $review->save();

        return response()->json(['data' => $review]);
    }

    public function reviewsDestroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeCms($request);
        EcommerceProductReview::whereKey($id)->delete();

        return response()->json(['success' => true]);
    }

    public function metaLogsIndex(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        return response()->json([
            'data' => MetaEventLog::orderByDesc('id')->take(100)->get(),
        ]);
    }

    public function seedDemo(Request $request): JsonResponse
    {
        $this->authorizeCms($request);
        (new \Database\Seeders\EcommerceCmsDemoSeeder)->run();

        if (function_exists('clear_store_settings_cache')) {
            clear_store_settings_cache();
        }

        return response()->json([
            'success' => true,
            'message' => 'Default CMS pages, blogs, banners, and demo coupon seeded successfully.',
        ]);
    }
}
