<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontV1ContentController extends Controller
{
    public function page(string $slug): JsonResponse
    {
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
        return response()->json(['data' => []]);
    }

    public function blogs(): JsonResponse
    {
        return response()->json(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0]]);
    }

    public function blog(string $slug): JsonResponse
    {
        abort(404);
    }

    public function submitContact(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json([
            'message' => 'Thank you for contacting us. We will get back to you shortly.',
        ]);
    }
}
