<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EcommerceCmsBlog;
use App\Models\EcommerceCmsBlogCategory;
use App\Models\EcommerceCmsPage;
use App\Models\Message;
use App\Services\DefaultCmsPagesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontV1ContentController extends Controller
{
    public function pages(): JsonResponse
    {
        $pages = EcommerceCmsPage::where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['slug', 'title', 'sort_order']);

        if ($pages->isEmpty()) {
            $list = collect(DefaultCmsPagesService::all())
                ->map(fn ($p) => [
                    'slug' => $p['slug'],
                    'title' => $p['title'],
                    'sort_order' => $p['sort_order'],
                ])
                ->values()
                ->all();

            return response()->json(['data' => $list]);
        }

        return response()->json([
            'data' => $pages->map(fn ($p) => [
                'slug' => $p->slug,
                'title' => $p->title,
                'sort_order' => (int) ($p->sort_order ?? 0),
            ])->values()->all(),
        ]);
    }

    public function page(string $slug): JsonResponse
    {
        $aliases = [
            'about' => ['about-us', 'about'],
            'about-us' => ['about-us', 'about'],
            'privacy' => ['privacy-policy', 'privacy'],
            'privacy-policy' => ['privacy-policy', 'privacy'],
            'terms' => ['terms', 'terms-and-conditions'],
            'terms-and-conditions' => ['terms', 'terms-and-conditions'],
            'refund' => ['refund-policy', 'refund'],
            'refund-policy' => ['refund-policy', 'refund'],
            'shipping' => ['shipping-policy', 'shipping'],
            'shipping-policy' => ['shipping-policy', 'shipping'],
            'payment' => ['payment-policy', 'payment'],
            'payment-policy' => ['payment-policy', 'payment'],
        ];

        $clean = strtolower(trim($slug));
        $candidates = $aliases[$clean] ?? [$clean];

        $page = EcommerceCmsPage::whereIn('slug', $candidates)
            ->where('is_published', true)
            ->first();

        if ($page && trim(strip_tags((string) $page->content)) !== '') {
            $html = (string) $page->content;

            return response()->json([
                'data' => [
                    'slug' => $page->slug,
                    'title' => $page->title,
                    'content' => $html,
                    'content_html' => $html,
                ],
            ]);
        }

        $defaultPage = DefaultCmsPagesService::findBySlug($clean);
        if ($defaultPage) {
            return response()->json([
                'data' => [
                    'slug' => $page ? $page->slug : $defaultPage['slug'],
                    'title' => $page ? $page->title : $defaultPage['title'],
                    'content' => $defaultPage['content'],
                    'content_html' => $defaultPage['content'],
                ],
            ]);
        }

        $s = store_settings();
        $title = $page ? $page->title : ucwords(str_replace('-', ' ', $slug));
        $body = $s->seo_meta_description ?: ($s->footer_text ?: '');
        $html = $body !== '' ? '<p>' . e($body) . '</p>' : '';

        return response()->json([
            'data' => [
                'slug' => $slug,
                'title' => $title,
                'content' => $html,
                'content_html' => $html,
            ],
        ]);
    }

    public function blogCategories(): JsonResponse
    {
        $cats = EcommerceCmsBlogCategory::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'data' => $cats->map(fn ($c) => [
                'id' => $c->id,
                'slug' => $c->slug,
                'name' => $c->name,
                'description' => $c->description,
            ])->values()->all(),
        ]);
    }

    public function blogs(Request $request): JsonResponse
    {
        $perPage = min(24, max(1, (int) $request->get('per_page', 12)));
        $query = EcommerceCmsBlog::with('category')
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($request->filled('category_slug')) {
            $slug = (string) $request->get('category_slug');
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn ($b) => [
                'id' => $b->id,
                'slug' => $b->slug,
                'title' => $b->title,
                'excerpt' => $b->excerpt,
                'content' => $b->content,
                'image_url' => $b->image_path ? asset($b->image_path) : null,
                'author_name' => $b->author_name,
                'published_at' => optional($b->published_at)->toDateTimeString(),
                'category' => $b->category ? [
                    'id' => $b->category->id,
                    'slug' => $b->category->slug,
                    'name' => $b->category->name,
                ] : null,
            ])->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function blog(string $slug): JsonResponse
    {
        $b = EcommerceCmsBlog::with('category')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $b->id,
                'slug' => $b->slug,
                'title' => $b->title,
                'excerpt' => $b->excerpt,
                'content' => $b->content,
                'image_url' => $b->image_path ? asset($b->image_path) : null,
                'author_name' => $b->author_name,
                'published_at' => optional($b->published_at)->toDateTimeString(),
                'category' => $b->category ? [
                    'id' => $b->category->id,
                    'slug' => $b->category->slug,
                    'name' => $b->category->name,
                ] : null,
            ],
        ]);
    }

    public function submitContact(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        if (class_exists(Message::class)) {
            try {
                Message::create([
                    'name' => $data['name'],
                    'email' => $data['email'] ?? null,
                    'subject' => $data['subject'] ?? 'Storefront Inquiry',
                    'message' => $data['message'],
                ]);
            } catch (\Throwable $e) {
                // Keep public contact resilient even if optional columns differ
            }
        }

        return response()->json([
            'message' => 'Thank you for contacting us. We will get back to you shortly.',
        ]);
    }
}
