<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ecommerce_cms_theme_configs')) {
            return;
        }

        Schema::create('ecommerce_cms_theme_configs', function (Blueprint $table) {
            $table->id();
            $table->string('theme_key', 40)->unique();
            $table->string('font_family', 80)->default('Hind Siliguri');
            $table->json('palette');
            $table->string('logo_path', 2048)->nullable();
            $table->string('favicon_path', 2048)->nullable();
            $table->json('layout_config')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_cms_theme_configs');
    }
};
