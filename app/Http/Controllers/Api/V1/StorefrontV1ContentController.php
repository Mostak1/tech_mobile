<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EcommerceCmsBlog;
use App\Models\EcommerceCmsBlogCategory;
use App\Models\EcommerceCmsPage;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontV1ContentController extends Controller
{
    public function page(string $slug): JsonResponse
    {
        $page = EcommerceCmsPage::where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if ($page) {
            return response()->json([
                'data' => [
                    'slug' => $page->slug,
                    'title' => $page->title,
                    'content' => (string) ($page->content ?? ''),
                ],
            ]);
        }

        $s = store_settings();
        $titles = [
            'about-us' => 'About Us',
            'contact-us' => 'Contact Us',
            'terms' => 'Terms & Conditions',
            'privacy-policy' => 'Privacy Policy',
            'refund-policy' => 'Refund & Return Policy',
        ];

        $title = $titles[$slug] ?? ucwords(str_replace('-', ' ', $slug));
        $body = $s->seo_meta_description ?: ($s->footer_text ?: '');

        return response()->json([
            'data' => [
                'slug' => $slug,
                'title' => $title,
                'content' => '<p>' . e($body) . '</p>',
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
