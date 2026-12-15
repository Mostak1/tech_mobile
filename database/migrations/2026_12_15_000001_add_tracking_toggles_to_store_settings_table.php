<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('store_settings', 'meta_pixel_enabled')) {
                $table->boolean('meta_pixel_enabled')->default(true)->after('meta_pixel_id');
            }
            if (! Schema::hasColumn('store_settings', 'gtm_enabled')) {
                $table->boolean('gtm_enabled')->default(true)->after('gtm_id');
            }
            if (! Schema::hasColumn('store_settings', 'ga4_enabled')) {
                $table->boolean('ga4_enabled')->default(true)->after('ga4_id');
            }
            if (! Schema::hasColumn('store_settings', 'meta_capi_enabled')) {
                $table->boolean('meta_capi_enabled')->default(true)->after('meta_capi_test_code');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('store_settings')) {
            return;
        }

        Schema::table('store_settings', function (Blueprint $table) {
            foreach (['meta_pixel_enabled', 'gtm_enabled', 'ga4_enabled', 'meta_capi_enabled'] as $col) {
                if (Schema::hasColumn('store_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
