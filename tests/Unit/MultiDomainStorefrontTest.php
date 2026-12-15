<?php

namespace Tests\Unit;

use App\Http\Middleware\IdentifyTenant;
use App\Models\StoreSetting;
use App\Models\Tenant;
use App\Routing\TenantModeValidator;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class MultiDomainStorefrontTest extends TestCase
{
    public function test_tenant_mode_validator_separates_storefront_and_pos_routes(): void
    {
        $validator = new TenantModeValidator;
        $request = Request::create('/', 'GET');

        $storeRoute = new Route('GET', '/', fn () => 'store');
        $storeRoute->setAction(['tenant_mode' => 'storefront']);

        $posRoute = new Route('GET', '/', fn () => 'pos');
        $posRoute->setAction(['tenant_mode' => 'pos']);

        $sharedRoute = new Route('GET', '/csrf-token', fn () => 'ok');

        // POS mode
        app()->instance('tenant.mode', 'pos');
        $this->assertFalse(IdentifyTenant::isStorefrontMode());
        $this->assertFalse($validator->matches($storeRoute, $request));
        $this->assertTrue($validator->matches($posRoute, $request));
        $this->assertTrue($validator->matches($sharedRoute, $request));

        // Storefront mode
        app()->instance('tenant.mode', 'storefront');
        $this->assertTrue(IdentifyTenant::isStorefrontMode());
        $this->assertTrue($validator->matches($storeRoute, $request));
        $this->assertFalse($validator->matches($posRoute, $request));
        $this->assertTrue($validator->matches($sharedRoute, $request));
    }

    public function test_store_url_adapts_to_storefront_vs_pos_mode(): void
    {
        app()->instance('tenant.mode', 'pos');
        $this->assertStringEndsWith('/online_store', store_url());
        $this->assertStringEndsWith('/online_store/shop', store_url('shop'));

        app()->instance('tenant.mode', 'storefront');
        $this->assertSame(url('/'), store_url());
        $this->assertStringEndsWith('/shop', store_url('shop'));
    }

    public function test_store_view_resolves_active_theme_and_falls_back_to_store(): void
    {
        $modern = new StoreSetting(['active_theme' => 'modern']);
        $this->assertTrue(View::exists('themes.modern.index'));
        $view = store_view('index', [], $modern);
        $this->assertSame('themes.modern.index', $view->name());

        // Non-existent view in modern theme falls back to store.shop
        $shopView = store_view('shop', [], $modern);
        $this->assertSame('store.shop', $shopView->name());

        // Ghorer Bazar theme resolves all core storefront views
        $gb = new StoreSetting(['active_theme' => 'ghorerbazar']);
        $this->assertSame('themes.ghorerbazar.index', store_view('index', [], $gb)->name());
        $this->assertSame('themes.ghorerbazar.shop', store_view('shop', [], $gb)->name());
        $this->assertSame('themes.ghorerbazar.product', store_view('product', [], $gb)->name());
        $this->assertSame('themes.ghorerbazar.checkout', store_view('checkout', [], $gb)->name());

        // Default theme resolves to store.index
        $default = new StoreSetting(['active_theme' => 'default']);
        $defaultView = store_view('index', [], $default);
        $this->assertSame('store.index', $defaultView->name());
    }

    public function test_store_setting_and_tenant_support_new_storefront_attributes(): void
    {
        $setting = new StoreSetting([
            'active_theme' => 'modern',
            'meta_pixel_id' => '1234567890',
            'gtm_id' => 'GTM-TEST123',
            'ga4_id' => 'G-TEST1234',
        ]);

        $this->assertSame('modern', $setting->active_theme);
        $this->assertSame('1234567890', $setting->meta_pixel_id);
        $this->assertSame('GTM-TEST123', $setting->gtm_id);
        $this->assertSame('G-TEST1234', $setting->ga4_id);

        $tenant = new Tenant([
            'name' => 'Demo Client',
            'subdomain' => 'demo-pos',
            'store_domain' => 'demoshop.com',
            'store_subdomain' => 'demo-shop',
            'store_theme' => 'modern',
        ]);

        $this->assertSame('https://demoshop.com', $tenant->storeUrl('https'));
        $tenant->store_domain = null;
        $this->assertSame('https://demo-shop.techseba.com', $tenant->storeUrl('https', 'techseba.com'));
    }

    public function test_storefront_v1_theme_service_exposes_four_smartwebui_themes(): void
    {
        $themes = \App\Services\StorefrontV1ThemeService::THEMES;

        $this->assertCount(4, $themes);
        foreach (['theme-a', 'theme-b', 'theme-c', 'theme-d'] as $id) {
            $this->assertArrayHasKey($id, $themes);
            $this->assertArrayHasKey('palette', $themes[$id]);
            $this->assertArrayHasKey('primary', $themes[$id]['palette']);
            $this->assertArrayHasKey('nav', $themes[$id]['palette']);
        }
    }

    public function test_storefront_v1_theme_service_applies_store_setting_colors(): void
    {
        $service = new \App\Services\StorefrontV1ThemeService();
        $basePalette = \App\Services\StorefrontV1ThemeService::THEMES['theme-a']['palette'];
        $setting = new StoreSetting([
            'primary_color' => '#e11d48',
            'secondary_color' => '#fde047',
        ]);

        $updated = $service->applyStoreColorOverrides($basePalette, $setting);

        $this->assertSame('#e11d48', $updated['primary']);
        $this->assertSame('#ffffff', $updated['primary_ink']);
        $this->assertSame('#fde047', $updated['secondary']);
        $this->assertSame('#111827', $updated['secondary_ink']);
        $this->assertSame('#fde047', $updated['nav']);
        $this->assertSame('#111827', $updated['nav_ink']);
    }
}
