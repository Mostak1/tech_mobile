<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('store_settings', 'active_theme')) {
                $table->string('active_theme', 64)->default('default')->after('homepage_layout');
            }
            if (! Schema::hasColumn('store_settings', 'meta_pixel_id')) {
                $table->string('meta_pixel_id', 64)->nullable()->after('seo_meta_description');
            }
            if (! Schema::hasColumn('store_settings', 'gtm_id')) {
                $table->string('gtm_id', 64)->nullable()->after('meta_pixel_id');
            }
            if (! Schema::hasColumn('store_settings', 'ga4_id')) {
                $table->string('ga4_id', 64)->nullable()->after('gtm_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            foreach (['active_theme', 'meta_pixel_id', 'gtm_id', 'ga4_id'] as $col) {
                if (Schema::hasColumn('store_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
