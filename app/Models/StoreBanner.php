<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class StoreBanner extends Model
{
    protected $fillable = ['title', 'subtitle', 'badge', 'position', 'sort_order', 'link', 'image', 'active'];

    protected $casts = [
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Safely ensure CMS columns exist on tenant databases without requiring CLI access.
     */
    public static function ensureCmsColumns(): void
    {
        if (! Schema::hasTable('store_banners')) {
            return;
        }

        $missingSubtitle = ! Schema::hasColumn('store_banners', 'subtitle');
        $missingBadge = ! Schema::hasColumn('store_banners', 'badge');
        $missingSortOrder = ! Schema::hasColumn('store_banners', 'sort_order');

        if (! $missingSubtitle && ! $missingBadge && ! $missingSortOrder) {
            return;
        }

        Schema::table('store_banners', function (Blueprint $table) use ($missingSubtitle, $missingBadge, $missingSortOrder) {
            if ($missingSubtitle) {
                $table->string('subtitle', 255)->nullable()->after('title');
            }
            if ($missingBadge) {
                $table->string('badge', 80)->nullable()->after('subtitle');
            }
            if ($missingSortOrder) {
                $table->integer('sort_order')->default(0)->after('position');
            }
        });
    }
}
