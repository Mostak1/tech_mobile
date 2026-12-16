<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EcommerceProductReview;
use App\Models\Product;
use App\Services\StorefrontV1DemoDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontV1ReviewController extends Controller
{
    public function index(string $slug): JsonResponse
    {
        $demoService = app(StorefrontV1DemoDataService::class);
        if ($demoService->isPreviewMode()) {
            $themeId = $demoService->effectiveThemeId(store_active_theme());

            return response()->json($demoService->reviewsForProduct($themeId, $slug));
        }

        $product = $this->resolveProduct($slug);
        $reviews = EcommerceProductReview::where('product_id', $product->id)
            ->where('is_approved', true)
            ->orderByDesc('id')
            ->get();

        $count = $reviews->count();
        $avg = $count > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        return response()->json([
            'data' => $reviews->map(fn ($r) => [
                'id' => $r->id,
                'reviewer_name' => $r->reviewer_name,
                'rating' => $r->rating,
                'comment' => $r->comment,
                'images' => $r->images ?? [],
                'created_at' => optional($r->created_at)->toDateTimeString(),
            ])->values()->all(),
            'summary' => [
                'average' => $avg,
                'total' => $count,
            ],
        ]);
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $product = $this->resolveProduct($slug);
        $user = $request->user();

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:2000'],
            'reviewer_name' => ['nullable', 'string', 'max:120'],
        ]);

        $review = EcommerceProductReview::create([
            'product_id' => $product->id,
            'ecommerce_client_id' => $user ? $user->id : null,
            'reviewer_name' => $data['reviewer_name'] ?: ($user->username ?? $user->name ?? 'Customer'),
            'rating' => (int) $data['rating'],
            'comment' => $data['comment'],
            'is_approved' => true,
        ]);

        return response()->json(['data' => $review], 201);
    }

    protected function resolveProduct(string $slug): Product
    {
        $id = is_numeric($slug) ? (int) $slug : (preg_match('/-(\d+)$/', $slug, $m) ? (int) $m[1] : null);

        return Product::whereNull('deleted_at')
            ->when($id !== null, fn ($q) => $q->where('id', $id), fn ($q) => $q->where('code', $slug))
            ->firstOrFail();
    }
}
