<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ecommerce_cms_pages')) {
            Schema::create('ecommerce_cms_pages', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('title', 255);
                $table->longText('content')->nullable();
                $table->boolean('is_published')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_cms_blog_categories')) {
            Schema::create('ecommerce_cms_blog_categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('name', 190);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_cms_blogs')) {
            Schema::create('ecommerce_cms_blogs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('blog_category_id')->nullable()->index();
                $table->string('slug', 160)->unique();
                $table->string('title', 255);
                $table->text('excerpt')->nullable();
                $table->longText('content')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('author_name', 120)->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_product_reviews')) {
            Schema::create('ecommerce_product_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('product_id')->index();
                $table->unsignedBigInteger('ecommerce_client_id')->nullable()->index();
                $table->string('reviewer_name', 120);
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('comment')->nullable();
                $table->json('images')->nullable();
                $table->boolean('is_approved')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_customer_addresses')) {
            Schema::create('ecommerce_customer_addresses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ecommerce_client_id')->index();
                $table->string('label', 60)->default('Home');
                $table->string('name', 190);
                $table->string('phone', 40);
                $table->string('division', 80)->nullable();
                $table->string('district', 80)->nullable();
                $table->string('upazila', 80)->nullable();
                $table->text('address');
                $table->boolean('is_default_shipping')->default(false);
                $table->boolean('is_default_billing')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_coupons')) {
            Schema::create('ecommerce_coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('type', 20)->default('percent'); // percent | fixed
                $table->decimal('value', 12, 2)->default(0);
                $table->decimal('min_order', 12, 2)->default(0);
                $table->decimal('max_discount', 12, 2)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_invoice_links')) {
            Schema::create('ecommerce_invoice_links', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('online_order_id')->index();
                $table->string('slug', 40)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ecommerce_order_attributions')) {
            Schema::create('ecommerce_order_attributions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('online_order_id')->index();
                $table->string('fbclid', 255)->nullable();
                $table->string('fbp', 255)->nullable();
                $table->string('fbc', 255)->nullable();
                $table->string('utm_source', 120)->nullable();
                $table->string('utm_medium', 120)->nullable();
                $table->string('utm_campaign', 120)->nullable();
                $table->text('landing_url')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('meta_event_logs')) {
            Schema::create('meta_event_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('online_order_id')->nullable()->index();
                $table->string('event_name', 60);
                $table->string('event_id', 120)->nullable();
                $table->string('status', 30)->default('pending');
                $table->text('response_body')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('store_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('store_settings', 'meta_capi_token')) {
                $table->text('meta_capi_token')->nullable()->after('ga4_id');
            }
            if (! Schema::hasColumn('store_settings', 'meta_capi_test_code')) {
                $table->string('meta_capi_test_code', 64)->nullable()->after('meta_capi_token');
            }
            if (! Schema::hasColumn('store_settings', 'google_site_verification')) {
                $table->string('google_site_verification', 128)->nullable()->after('meta_capi_test_code');
            }
            if (! Schema::hasColumn('store_settings', 'shipping_default_charge')) {
                $table->decimal('shipping_default_charge', 10, 2)->default(0)->after('google_site_verification');
            }
            if (! Schema::hasColumn('store_settings', 'shipping_district_charges')) {
                $table->json('shipping_district_charges')->nullable()->after('shipping_default_charge');
            }
            if (! Schema::hasColumn('store_settings', 'whatsapp_message')) {
                $table->string('whatsapp_message', 255)->nullable()->after('shipping_district_charges');
            }
            if (! Schema::hasColumn('store_settings', 'contact_hours')) {
                $table->string('contact_hours', 190)->nullable()->after('whatsapp_message');
            }
            if (! Schema::hasColumn('store_settings', 'contact_map_url')) {
                $table->text('contact_map_url')->nullable()->after('contact_hours');
            }
        });

        // Seed ecommerce_cms_manage permission and attach to Owner/Admin role (id = 1)
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            $permId = DB::table('permissions')->where('name', 'ecommerce_cms_manage')->value('id');
            if (! $permId) {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => 'ecommerce_cms_manage',
                    'label' => 'Manage E-Commerce CMS (Pages, Blogs, Coupons, Shipping, CAPI)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($permId && DB::table('roles')->where('id', 1)->exists()) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => 1,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'meta_event_logs',
            'ecommerce_order_attributions',
            'ecommerce_invoice_links',
            'ecommerce_coupons',
            'ecommerce_customer_addresses',
            'ecommerce_product_reviews',
            'ecommerce_cms_blogs',
            'ecommerce_cms_blog_categories',
            'ecommerce_cms_pages',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('store_settings', function (Blueprint $table) {
            foreach ([
                'meta_capi_token',
                'meta_capi_test_code',
                'google_site_verification',
                'shipping_default_charge',
                'shipping_district_charges',
                'whatsapp_message',
                'contact_hours',
                'contact_map_url',
            ] as $col) {
                if (Schema::hasColumn('store_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
