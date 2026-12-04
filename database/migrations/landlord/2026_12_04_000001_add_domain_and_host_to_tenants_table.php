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
        Schema::connection('landlord')->table('tenants', function (Blueprint $table) {
            $table->string('subdomain')->nullable()->change();
            $table->string('domain')->nullable()->unique()->after('subdomain');
            $table->string('database_host')->default('127.0.0.1')->after('database_name');
            $table->string('database_port', 10)->default('3306')->after('database_host');
            $table->string('admin_email')->nullable()->after('database_password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('landlord')->table('tenants', function (Blueprint $table) {
            $table->dropUnique(['domain']);
            $table->dropColumn(['domain', 'database_host', 'database_port', 'admin_email']);
        });
    }
};
