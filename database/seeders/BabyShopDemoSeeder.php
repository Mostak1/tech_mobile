<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\product_warehouse;
use App\Models\StoreSetting;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class BabyShopDemoSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::whereNull('deleted_at')->first();
        if (! $unit) {
            $unit = Unit::create([
                'name' => 'Piece',
                'ShortName' => 'pc',
                'operator' => '*',
                'operator_value' => 1,
            ]);
        }

        $warehouses = Warehouse::whereNull('deleted_at')->get();
        if ($warehouses->isEmpty()) {
            $warehouses = collect([
                Warehouse::create([
                    'name' => 'Main Warehouse',
                    'city' => 'Dhaka',
                    'mobile' => '01700000000',
                    'zip' => '1200',
                    'email' => 'warehouse@ilhan.bd',
                    'country' => 'Bangladesh',
                ]),
            ]);
        }

        $catNames = [
            'diaper' => 'Reusable Cloth Diapers',
            'toy' => 'Baby Toys & Teethers',
            'feeding' => 'Baby Feeding & Bottles',
            'clothing' => 'Baby Clothing & Swaddles',
            'care' => 'Baby Care & Bath',
            'gear' => 'Baby Gear & Carriers',
        ];

        $categories = [];
        foreach ($catNames as $key => $name) {
            $cat = Category::whereNull('deleted_at')->where('name', $name)->first();
            if (! $cat) {
                $cat = Category::create([
                    'code' => strtoupper('CAT-' . $key),
                    'name' => $name,
                ]);
            }
            $categories[$key] = $cat;
        }

        $brandNames = ['Ilhan Baby', 'KiddoCare', 'EcoNest', 'LittleJoy'];
        $brands = [];
        foreach ($brandNames as $bName) {
            $b = Brand::whereNull('deleted_at')->where('name', $bName)->first();
            if (! $b) {
                $b = Brand::create(['name' => $bName, 'description' => $bName . ' Baby Essentials']);
            }
            $brands[] = $b;
        }

        $items = [
            // 1..10 Reusable Cloth Diapers
            ['diaper', 'Eco Pocket Reusable Cloth Diaper - Pastel Mint', 450, 10, true],
            ['diaper', 'Bamboo Charcoal Reusable Diaper with 2 Inserts', 580, 15, true],
            ['diaper', 'Newborn Snap-Fit Washable Cloth Diaper (Pack of 3)', 1250, 10, true],
            ['diaper', 'Waterproof PUL Swim & Potty Training Diaper', 490, 0, false],
            ['diaper', 'Organic Cotton 5-Layer Diaper Booster Insert (4 Pcs)', 520, 0, false],
            ['diaper', 'Overnight Heavy-Absorbent Reusable Cloth Diaper', 650, 12, false],
            ['diaper', 'Floral Print Pocket Cloth Diaper with Microfiber Pad', 470, 0, false],
            ['diaper', 'Unisex Dino Print Washable Baby Diaper (0-3 Years)', 480, 10, false],
            ['diaper', 'Wet & Dry Zippered Reusable Diaper Storage Bag', 390, 0, false],
            ['diaper', 'Starter Combo: 6 Reusable Cloth Diapers + 6 Inserts', 2450, 15, true],

            // 11..20 Baby Toys & Teethers
            ['toy', 'Natural Beechwood & Silicone Stacking Ring Tower', 790, 10, true],
            ['toy', 'Soft Silicone Bunny Teether & Rattle Toy', 360, 0, true],
            ['toy', 'Montessori Wooden Sensory Shape Sorter Box', 1150, 15, false],
            ['toy', 'BPA-Free Fruit Nibbler Pacifier & Teether Set', 320, 0, false],
            ['toy', 'Musical Crib Mobile Hanging Plush Toy', 1490, 10, false],
            ['toy', 'Soft Cloth Crinkle Sensory Book for Infants', 420, 0, false],
            ['toy', 'Floating Silicone Bath Squirt Toys (Set of 4)', 540, 10, false],
            ['toy', 'Push & Go Friction Animal Toy Cars (3 Pack)', 680, 0, false],
            ['toy', 'Rainbow Silicone Nesting Cups Educational Toy', 620, 12, false],
            ['toy', 'Tummy Time Water Play Mat with Floating Sea Toys', 890, 10, true],

            // 21..30 Baby Feeding & Bottles
            ['feeding', 'Anti-Colic Wide Neck PP Feeding Bottle 240ml', 550, 10, true],
            ['feeding', 'Food-Grade Silicone Suction Divided Plate & Spoon', 720, 12, true],
            ['feeding', 'Stainless Steel Insulated Baby Sippy Cup 260ml', 680, 0, false],
            ['feeding', 'Soft Silicone Catch-All Waterproof Baby Bibs (2 Pcs)', 460, 0, false],
            ['feeding', '360-Degree Bottle & Nipple Silicone Cleaning Brush Set', 380, 0, false],
            ['feeding', 'Portable 4-Layer Milk Powder Formula Dispenser', 340, 10, false],
            ['feeding', 'Electric Steam Baby Bottle Sterilizer & Dryer', 3450, 10, true],
            ['feeding', 'Manual Ergonomic Silicone Breast Pump with Lid', 850, 0, false],
            ['feeding', 'Bendable Heat-Sensing Soft Tip Baby Spoons (2 Pack)', 290, 0, false],
            ['feeding', 'Complete Weaning Silicone Bowl, Cup & Bib Gift Set', 1390, 15, false],

            // 31..38 Baby Clothing & Swaddles
            ['clothing', 'Organic Cotton Newborn Button Romper Onesie', 650, 10, true],
            ['clothing', 'Breathable Bamboo Muslin Swaddle Blanket (120x120cm)', 780, 12, true],
            ['clothing', 'Full-Sleeve Soft Cotton Baby Bodysuit (Pack of 3)', 1190, 10, false],
            ['clothing', 'Newborn Hospital Welcome 5-Piece Cotton Gift Set', 1450, 15, false],
            ['clothing', 'Anti-Scratch Cotton Baby Mittens & Booties (3 Pairs)', 350, 0, false],
            ['clothing', 'Hooded Fleece Winter Baby Sleeping Bag Swaddle', 1290, 10, false],
            ['clothing', 'Soft Knitted Breathable Baby Cardigan Sweater', 950, 0, false],
            ['clothing', 'Muslin Cotton Burp Cloths Super Absorbent (4 Pack)', 560, 0, false],

            // 39..44 Baby Care & Bath
            ['care', 'Tear-Free Organic Oat Baby Wash & Shampoo 300ml', 690, 10, true],
            ['care', 'Gentle Chamomile Baby Moisturizing Lotion 250ml', 620, 0, false],
            ['care', 'Ultra-Soft Bamboo Hooded Baby Bath Towel (Animal Ear)', 880, 12, true],
            ['care', 'Foldable Non-Slip Newborn Bath Tub with Thermometer', 2350, 10, false],
            ['care', 'Baby Grooming Kit: Nail Clipper, Comb & Nasal Aspirator', 590, 0, false],
            ['care', 'Natural Zinc Oxide Diaper Rash Barrier Cream 100g', 540, 0, false],

            // 45..50 Baby Gear & Carriers
            ['gear', 'Lightweight One-Hand Fold Travel Baby Stroller', 7900, 12, true],
            ['gear', 'Ergonomic 4-in-1 Breathable Mesh Baby Carrier', 2450, 15, true],
            ['gear', 'Multi-Pocket Waterproof Mummy Diaper Backpack', 1890, 10, false],
            ['gear', 'Portable Foldable Baby Mosquito Net Bed with Pillow', 1150, 0, false],
            ['gear', 'Memory Foam Anti-Flat Head Newborn Shaping Pillow', 580, 10, false],
            ['gear', '360-Degree Rotating Convertible Baby Car Seat', 11500, 10, false],
        ];

        foreach ($items as $idx => $row) {
            $num = $idx + 1;
            [$catKey, $name, $price, $discountPct, $featured] = $row;
            $code = sprintf('BABY-%03d', $num);
            $cost = round($price * 0.65, 2);

            $img1 = sprintf('baby_demo/baby_%02d_1.jpg', $num);
            $img2 = sprintf('baby_demo/baby_%02d_2.jpg', $num);
            $img3 = sprintf('baby_demo/baby_%02d_3.jpg', $num);

            $product = Product::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'Type_barcode' => 'CODE128',
                    'cost' => $cost,
                    'price' => $price,
                    'wholesale_price' => round($price * 0.85, 2),
                    'min_price' => round($price * 0.80, 2),
                    'unit_id' => $unit->id,
                    'unit_sale_id' => $unit->id,
                    'unit_purchase_id' => $unit->id,
                    'stock_alert' => 5,
                    'category_id' => $categories[$catKey]->id,
                    'brand_id' => $brands[$idx % count($brands)]->id,
                    'is_variant' => 0,
                    'is_imei' => 0,
                    'tax_method' => '1',
                    'discount' => $discountPct,
                    'discount_method' => '1',
                    'image' => $img1,
                    'is_active' => 1,
                    'is_featured' => $featured ? 1 : 0,
                    'hide_from_online_store' => 0,
                    'type' => 'is_single',
                    'note' => $name . ' — Safe, baby-friendly, tested quality for everyday comfort and care.',
                ]
            );

            // Ensure 3 gallery images exist per product
            ProductImage::where('product_id', $product->id)->delete();
            foreach ([$img1, $img2, $img3] as $sort => $imgPath) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $imgPath,
                    'is_main' => $sort === 0,
                    'sort_order' => $sort,
                ]);
            }

            // Ensure opening stock in warehouses
            foreach ($warehouses as $w) {
                $pw = product_warehouse::where('product_id', $product->id)
                    ->where('warehouse_id', $w->id)
                    ->whereNull('product_variant_id')
                    ->first();

                if (! $pw) {
                    product_warehouse::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $w->id,
                        'qte' => 45 + ($num % 30),
                    ]);
                } elseif ($pw->qte <= 0) {
                    $pw->update(['qte' => 45 + ($num % 30)]);
                }
            }
        }

        // Seed CMS pages, blogs, coupon & update StoreSetting
        $this->call(EcommerceCmsDemoSeeder::class);

        $s = StoreSetting::first();
        if ($s) {
            $s->update([
                'enabled' => true,
                'store_name' => 'Ilhan Baby Shop',
                'currency_code' => '৳',
                'default_warehouse_id' => $warehouses->first()->id,
                'hero_title' => 'Gentle Care for Your Little One',
                'hero_subtitle' => 'Reusable cloth diapers, safe baby toys, feeding essentials & organic baby care.',
                'seo_meta_title' => 'Ilhan Baby Shop — Baby Toys, Reusable Diapers & Essentials',
                'seo_meta_description' => 'Shop authentic baby toys, eco-friendly reusable cloth diapers, feeding bottles, and newborn essentials with fast delivery.',
                'contact_email' => 'support@ilhan.bd',
                'contact_phone' => '+8801700000000',
                'contact_address' => 'Dhaka, Bangladesh',
                'topbar_text_left' => 'Free delivery on orders over ৳1,500',
                'topbar_text_right' => 'Cash on Delivery across Bangladesh',
            ]);
        }

        if (function_exists('clear_store_settings_cache')) {
            clear_store_settings_cache();
        }
    }
}
