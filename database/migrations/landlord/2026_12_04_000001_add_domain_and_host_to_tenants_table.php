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
            if ($schema->hasColumn('tenants', 'subdomain')) {
                $table->string('subdomain')->nullable()->change();
            }
            if (! $schema->hasColumn('tenants', 'domain')) {
                $table->string('domain')->nullable()->unique()->after('subdomain');
            }
            if (! $schema->hasColumn('tenants', 'database_host')) {
                $table->string('database_host')->default('127.0.0.1')->after('database_name');
            }
            if (! $schema->hasColumn('tenants', 'database_port')) {
                $table->string('database_port', 10)->default('3306')->after('database_host');
            }
            if (! $schema->hasColumn('tenants', 'admin_email')) {
                $table->string('admin_email')->nullable()->after('database_password');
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
            if ($schema->hasColumn('tenants', 'domain')) {
                $table->dropUnique(['domain']);
                $table->dropColumn('domain');
            }
            foreach (['database_host', 'database_port', 'admin_email'] as $col) {
                if ($schema->hasColumn('tenants', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
