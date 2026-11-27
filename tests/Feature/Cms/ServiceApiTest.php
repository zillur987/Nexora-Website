<?php

namespace Tests\Feature\Cms;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeService(string $slug, int $order, bool $active = true): Service
    {
        return Service::create([
            'title' => ucfirst($slug), 'slug' => $slug, 'short_description' => $slug,
            'sort_order' => $order, 'is_active' => $active,
        ]);
    }

    public function test_public_list_returns_only_active_services_in_order(): void
    {
        $this->makeService('b', 2);
        $this->makeService('a', 1);
        $this->makeService('hidden', 3, false);

        $this->getJson('/api/v1/site/services')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'a');
    }

    public function test_inactive_service_detail_is_not_found(): void
    {
        $this->makeService('hidden', 1, false);

        $this->getJson('/api/v1/site/services/hidden')->assertNotFound();
    }

    public function test_site_settings_expose_every_configured_key(): void
    {
        $this->getJson('/api/v1/site/settings')
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['general' => ['site_name'], 'contact' => ['email'], 'social', 'seo']]);
    }

    public function test_admin_endpoints_reject_guests(): void
    {
        $this->getJson('/api/v1/services')->assertUnauthorized();
        $this->putJson('/api/v1/settings/general', [])->assertUnauthorized();
    }
}
