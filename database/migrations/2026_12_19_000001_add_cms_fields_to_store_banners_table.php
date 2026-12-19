<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_banners')) {
            return;
        }

        Schema::table('store_banners', function (Blueprint $table) {
            if (! Schema::hasColumn('store_banners', 'subtitle')) {
                $table->string('subtitle', 255)->nullable()->after('title');
            }
            if (! Schema::hasColumn('store_banners', 'badge')) {
                $table->string('badge', 80)->nullable()->after('subtitle');
            }
            if (! Schema::hasColumn('store_banners', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('position');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('store_banners')) {
            return;
        }

        Schema::table('store_banners', function (Blueprint $table) {
            $cols = array_filter(['subtitle', 'badge', 'sort_order'], fn ($c) => Schema::hasColumn('store_banners', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
