<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureLandlordSuperAdmin;
use App\Http\Middleware\IdentifyTenant;
use App\Models\User;
use App\Services\TenantConnectionManager;
use App\Services\TenantProvisioningService;
use App\Support\SuperAdminContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Laravel\Passport\Passport;
use RuntimeException;
use Tests\TestCase;

class LandlordAccessControlTest extends TestCase
{
    protected function makeUser(string $email, int $statut = 1, int $id = 1): User
    {
        $user = new User([
            'firstname' => 'Test',
            'lastname' => 'User',
            'username' => explode('@', $email)[0],
            'email' => $email,
            'statut' => $statut,
            'role_id' => 1,
        ]);
        $user->id = $id;

        return $user;
    }

    public function test_super_admin_context_requires_both_exact_domain_and_email(): void
    {
        $superAdmin = $this->makeUser('mdmostaka@gmail.com', 1, 1);
        $otherUser = $this->makeUser('other@techseba.com', 1, 2);
        $inactiveSuperAdmin = $this->makeUser('mdmostaka@gmail.com', 0, 3);

        $mainReq = Request::create('https://pos.techseba.com/api/landlord/status', 'GET');
        $wrongDomainReq = Request::create('https://shop2.techseba.com/api/landlord/status', 'GET');

        $this->assertTrue(SuperAdminContext::isAllowed($mainReq, $superAdmin));
        $this->assertFalse(SuperAdminContext::isAllowed($wrongDomainReq, $superAdmin));
        $this->assertFalse(SuperAdminContext::isAllowed($mainReq, $otherUser));
        $this->assertFalse(SuperAdminContext::isAllowed($mainReq, $inactiveSuperAdmin));
        $this->assertFalse(SuperAdminContext::isAllowed($mainReq, null));
    }

    public function test_ensure_landlord_super_admin_middleware_blocks_wrong_domain_and_wrong_user(): void
    {
        $middleware = new EnsureLandlordSuperAdmin();
        $superAdmin = $this->makeUser('mdmostaka@gmail.com', 1, 1);
        $otherUser = $this->makeUser('staff@techseba.com', 1, 2);

        $wrongUserReq = Request::create('https://pos.techseba.com/api/landlord/status', 'GET');
        $wrongUserReq->setUserResolver(fn () => $otherUser);
        $res1 = $middleware->handle($wrongUserReq, fn () => response('ok', 200));
        $this->assertSame(403, $res1->getStatusCode());

        $wrongDomainReq = Request::create('https://admin.techseba.com/api/landlord/status', 'GET');
        $wrongDomainReq->setUserResolver(fn () => $superAdmin);
        $res2 = $middleware->handle($wrongDomainReq, fn () => response('ok', 200));
        $this->assertSame(403, $res2->getStatusCode());

        $validReq = Request::create('https://pos.techseba.com/api/landlord/status', 'GET');
        $validReq->setUserResolver(fn () => $superAdmin);
        $res3 = $middleware->handle($validReq, fn () => response('ok', 200));
        $this->assertSame(200, $res3->getStatusCode());
    }

    public function test_api_landlord_status_enforces_auth_domain_and_super_admin_email(): void
    {
        Config::set('database.connections.landlord.database', 'non_existent_test_landlord_db');

        $superAdmin = $this->makeUser('mdmostaka@gmail.com', 1, 1);
        $otherUser = $this->makeUser('staff@techseba.com', 1, 2);

        // Unauthenticated
        $this->getJson('https://pos.techseba.com/api/landlord/status')->assertStatus(401);

        // Wrong user on main domain
        Passport::actingAs($otherUser);
        $this->getJson('https://pos.techseba.com/api/landlord/status')->assertStatus(403);

        // Right user on wrong domain (central subdomain)
        Passport::actingAs($superAdmin);
        $this->getJson('https://admin.techseba.com/api/landlord/status')->assertStatus(403);

        // Right user on main domain
        Passport::actingAs($superAdmin);
        $this->getJson('https://pos.techseba.com/api/landlord/status')
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'admin_domain' => 'pos.techseba.com',
                'admin_email' => 'mdmostaka@gmail.com',
            ]);
    }

    public function test_parse_host_target_supports_domains_and_subdomains_and_blocks_main_domain(): void
    {
        $service = app(TenantProvisioningService::class);

        $sub = $service->parseHostTarget('shop2');
        $this->assertNull($sub['domain']);
        $this->assertSame('shop2', $sub['subdomain']);

        $fullSub = $service->parseHostTarget('https://Shop2.TechSeba.com/');
        $this->assertSame('shop2.techseba.com', $fullSub['domain']);
        $this->assertNull($fullSub['subdomain']);

        $customDomain = $service->parseHostTarget('newbusiness.com');
        $this->assertSame('newbusiness.com', $customDomain['domain']);
        $this->assertNull($customDomain['subdomain']);

        $this->expectException(RuntimeException::class);
        $service->parseHostTarget('https://pos.techseba.com');
    }

    public function test_identify_tenant_lets_main_domain_pass_without_redirecting(): void
    {
        $middleware = app(IdentifyTenant::class);
        $request = Request::create('https://pos.techseba.com/', 'GET');

        $response = $middleware->handle($request, function () {
            return response('ok', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ok', $response->getContent());
        $this->assertNull(TenantConnectionManager::getTenant());
    }
}
