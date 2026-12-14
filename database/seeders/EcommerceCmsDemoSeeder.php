<?php

namespace Database\Seeders;

use App\Models\EcommerceCmsBlog;
use App\Models\EcommerceCmsBlogCategory;
use App\Models\EcommerceCmsPage;
use App\Models\EcommerceCoupon;
use App\Models\StoreBanner;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class EcommerceCmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default CMS Pages
        $pages = [
            [
                'slug' => 'about-us',
                'title' => 'About Us',
                'content' => '<h2>Who We Are</h2><p>We are committed to bringing authentic, high-quality products directly to your doorstep with transparent pricing and fast nationwide delivery.</p>',
                'sort_order' => 1,
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => '<h2>Privacy Policy</h2><p>We respect your privacy and protect your personal information. Order details are used strictly to process and deliver your purchases.</p>',
                'sort_order' => 2,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms & Conditions',
                'content' => '<h2>Terms &amp; Conditions</h2><p>By placing an order on our storefront, you agree to our standard delivery timelines, payment terms, and return guidelines.</p>',
                'sort_order' => 3,
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund & Return Policy',
                'content' => '<h2>Easy Returns &amp; Refunds</h2><p>If you receive a damaged or incorrect item, please contact our support team within 48 hours of delivery for a prompt replacement or refund.</p>',
                'sort_order' => 4,
            ],
            [
                'slug' => 'faq',
                'title' => 'Frequently Asked Questions',
                'content' => '<h2>FAQ</h2><p><strong>Do you offer Cash on Delivery?</strong> Yes, Cash on Delivery is available across Bangladesh.</p>',
                'sort_order' => 5,
            ],
        ];

        foreach ($pages as $p) {
            EcommerceCmsPage::firstOrCreate(
                ['slug' => $p['slug']],
                array_merge($p, ['is_published' => true])
            );
        }

        // 2. Default Blog Categories & Sample Posts
        $blogCat = EcommerceCmsBlogCategory::firstOrCreate(
            ['slug' => 'guides'],
            ['name' => 'Shopping Guides', 'description' => 'Tips, guides, and product highlights.', 'is_active' => true]
        );

        EcommerceCmsBlog::firstOrCreate(
            ['slug' => 'welcome-to-our-online-store'],
            [
                'blog_category_id' => $blogCat->id,
                'title' => 'Welcome to Our Online Store',
                'excerpt' => 'Discover our curated collection of quality products with fast home delivery.',
                'content' => '<p>Thank you for visiting our online store! Explore our categories, enjoy seasonal discounts, and order easily with Cash on Delivery.</p>',
                'image_path' => 'images/store/demo/hero-main.svg',
                'author_name' => 'Store Team',
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        // 3. Default Welcome Coupon
        EcommerceCoupon::firstOrCreate(
            ['code' => 'WELCOME10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_order' => 500,
                'max_discount' => 300,
                'is_active' => true,
            ]
        );

        // 4. Default Store Banners (only if none exist)
        if (StoreBanner::count() === 0) {
            StoreBanner::create([
                'title' => 'Pure & Fresh Essentials',
                'position' => 'hero',
                'image' => 'images/store/demo/hero-main.svg',
                'link' => '/shop',
                'active' => true,
            ]);
            StoreBanner::create([
                'title' => 'Exclusive Combo Deals',
                'position' => 'top_right',
                'image' => 'images/store/demo/hero-side.svg',
                'link' => '/shop?deals=1',
                'active' => true,
            ]);
        }

        // 5. Ensure default StoreSetting has sensible visual defaults if blank
        $s = StoreSetting::first();
        if ($s) {
            $dirty = false;
            if (empty($s->logo_path)) {
                $s->logo_path = 'images/logo-default.png';
                $dirty = true;
            }
            if (empty($s->favicon_path)) {
                $s->favicon_path = 'images/favicon.ico';
                $dirty = true;
            }
            if (empty($s->hero_image_path)) {
                $s->hero_image_path = 'images/store/demo/hero-main.svg';
                $dirty = true;
            }
            if (empty($s->social_links)) {
                $s->social_links = [
                    ['platform' => 'facebook', 'url' => 'https://facebook.com'],
                    ['platform' => 'instagram', 'url' => 'https://instagram.com'],
                    ['platform' => 'youtube', 'url' => 'https://youtube.com'],
                ];
                $dirty = true;
            }
            if ($dirty) {
                $s->save();
            }
        }
    }
}
