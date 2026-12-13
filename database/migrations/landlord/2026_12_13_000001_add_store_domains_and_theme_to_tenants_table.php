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
        $schema = Schema::connection('landlord');

        $schema->table('tenants', function (Blueprint $table) use ($schema) {
            if (! $schema->hasColumn('tenants', 'store_subdomain')) {
                $table->string('store_subdomain')->nullable()->unique()->after('domain');
            }
            if (! $schema->hasColumn('tenants', 'store_domain')) {
                $table->string('store_domain')->nullable()->unique()->after('store_subdomain');
            }
            if (! $schema->hasColumn('tenants', 'store_theme')) {
                $table->string('store_theme', 64)->default('default')->after('store_domain');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('landlord');

        $schema->table('tenants', function (Blueprint $table) use ($schema) {
            if ($schema->hasColumn('tenants', 'store_subdomain')) {
                $table->dropUnique(['store_subdomain']);
                $table->dropColumn('store_subdomain');
            }
            if ($schema->hasColumn('tenants', 'store_domain')) {
                $table->dropUnique(['store_domain']);
                $table->dropColumn('store_domain');
            }
            if ($schema->hasColumn('tenants', 'store_theme')) {
                $table->dropColumn('store_theme');
            }
        });
    }
};
