<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantNas;
use App\Models\TenantRouter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantNasTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $tenantAdmin;
    protected TenantRouter $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'SpeedNet Online ISP',
            'company_name' => 'SpeedNet Communications Ltd.',
            'slug' => 'speednet',
            'status' => 'active',
            'subscription_expires_at' => now()->addDays(30),
        ]);

        $this->tenantAdmin = User::create([
            'name' => 'SpeedNet Admin',
            'email' => 'admin@speednet.com',
            'password' => bcrypt('password123'),
            'tenant_id' => $this->tenant->id,
            'role' => 'isp_admin',
            'status' => 'active',
        ]);

        $this->router = TenantRouter::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Core-BNG-CCR2004',
            'ip_address' => '103.150.10.1',
            'api_port' => 8728,
            'use_ssl' => false,
            'username' => 'somitysoft_api',
            'password' => 'router_secret_123',
            'radius_secret' => 'fleet_radius_pass_456',
            'connection_type' => 'hybrid',
            'model' => 'CCR2004-16G-2S+',
            'ros_version' => '7.14.2',
            'status' => 'online',
            'is_active' => true,
        ]);
    }

    public function test_tenant_admin_can_view_nas_directory(): void
    {
        TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'router_id' => $this->router->id,
            'nasname' => '103.150.10.1',
            'shortname' => 'CORE-BRAS-01',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'my_super_vault_secret',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenantAdmin)->get(route('tenant.network.nas'));

        $response->assertStatus(200);
        $response->assertSee(__('NAS & RADIUS Clients'));
        $response->assertSee('CORE-BRAS-01');
        $response->assertSee('103.150.10.1');
        $response->assertSee('MikroTik RouterOS');
        $response->assertDontSee('my_super_vault_secret')->assertDontSee('fleet_radius_pass_456');
    }

    public function test_tenant_admin_can_store_nas_client(): void
    {
        $payload = [
            'shortname' => 'DIST-BRAS-02',
            'nasname' => '10.200.0.1',
            'type' => 'mikrotik',
            'ports' => 1812,
            'coa_port' => 3799,
            'secret' => 'radius_secure_key_999',
            'server' => 'default',
            'community' => 'public',
            'description' => 'Secondary BRAS for Zone 2',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->tenantAdmin)
            ->post(route('tenant.network.nas.store'), $payload);

        $response->assertRedirect(route('tenant.network.nas'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tenant_nas', [
            'tenant_id' => $this->tenant->id,
            'shortname' => 'DIST-BRAS-02',
            'nasname' => '10.200.0.1',
            'type' => 'mikrotik',
            'ports' => 1812,
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $nas = TenantNas::where('shortname', 'DIST-BRAS-02')->first();
        $this->assertNotNull($nas);
        $this->assertEquals('radius_secure_key_999', $nas->decrypted_secret);
    }

    public function test_tenant_admin_can_store_nas_with_fleet_router_link(): void
    {
        $payload = [
            'shortname' => $this->router->name,
            'nasname' => $this->router->ip_address,
            'type' => 'mikrotik',
            'ports' => 1812,
            'coa_port' => 3799,
            'router_id' => $this->router->id,
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->tenantAdmin)
            ->post(route('tenant.network.nas.store'), $payload);

        $response->assertRedirect(route('tenant.network.nas'));

        $this->assertDatabaseHas('nas', ['tenant_id' => $this->tenant->id, 'secret' => 'fleet_radius_pass_456']);
        $this->assertDatabaseHas('tenant_nas', [
            'tenant_id' => $this->tenant->id,
            'router_id' => $this->router->id,
            'nasname' => $this->router->ip_address,
        ]);
    }

    public function test_nas_name_must_be_unique_per_tenant(): void
    {
        TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => '10.10.10.1',
            'shortname' => 'BRAS-01',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'secret123',
            'coa_port' => 3799,
        ]);

        $payload = [
            'shortname' => 'DUPLICATE-IP',
            'nasname' => '10.10.10.1',
            'type' => 'cisco',
            'ports' => 1812,
            'coa_port' => 3799,
            'secret' => 'secret456',
        ];

        $response = $this->actingAs($this->tenantAdmin)
            ->post(route('tenant.network.nas.store'), $payload);

        $response->assertSessionHasErrors(['nasname']);
    }

    public function test_tenant_admin_can_update_nas_client(): void
    {
        $nas = TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => '172.16.0.1',
            'shortname' => 'CISCO-AGG-01',
            'type' => 'cisco',
            'ports' => 1812,
            'secret' => 'original_secret',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenantAdmin)
            ->put(route('tenant.network.nas.update', $nas->id), [
                'shortname' => 'CISCO-AGG-MODIFIED',
                'nasname' => '172.16.0.1',
                'type' => 'juniper',
                'ports' => 1812,
                'coa_port' => 3799,
                'secret' => '', // leave empty to keep original
                'is_active' => '1',
            ]);

        $response->assertSessionHas('success');

        $nas->refresh();
        $this->assertEquals('CISCO-AGG-MODIFIED', $nas->shortname);
        $this->assertEquals('juniper', $nas->type);
        $this->assertEquals('original_secret', $nas->decrypted_secret);
    }

    public function test_tenant_admin_can_toggle_nas_status_via_ajax(): void
    {
        $nas = TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => '192.168.1.1',
            'shortname' => 'ROUTER-TOGGLE',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'secret123',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        app(\App\Services\Network\RadiusService::class)->syncNasClients($this->tenant);
        $this->assertDatabaseHas('nas', ['nasname' => $nas->nasname]);
        $response = $this->actingAs($this->tenantAdmin)
            ->patchJson(route('tenant.network.nas.toggle-status', $nas->id), ['is_active' => false]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_active' => false,
        ]);

        $this->assertFalse($nas->fresh()->is_active);
        $this->assertDatabaseMissing('nas', ['tenant_id' => $nas->tenant_id, 'nasname' => $nas->nasname]);

        $this->patchJson(route('tenant.network.nas.toggle-status', $nas->id), ['is_active' => false])
            ->assertOk()->assertJsonPath('is_active', false);

        // Toggle back to active
        $response2 = $this->actingAs($this->tenantAdmin)
            ->patchJson(route('tenant.network.nas.toggle-status', $nas->id), ['is_active' => true]);

        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'is_active' => true,
        ]);

        $this->assertTrue($nas->fresh()->is_active);
        $this->assertDatabaseHas('nas', ['tenant_id' => $nas->tenant_id, 'nasname' => $nas->nasname]);
    }

    public function test_tenant_admin_can_test_coa_socket(): void
    {
        $nas = TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => '127.0.0.1',
            'shortname' => 'TEST-COA-NAS',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'test_secret',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenantAdmin)
            ->postJson(route('tenant.network.nas.test-coa', $nas->id));

        $response->assertStatus(422)->assertJsonPath('success', false);
        $this->assertContains($response->json('result'), ['socket_error', 'timeout']);
    }

    public function test_coa_probe_validates_a_signed_reply_and_rejects_an_invalid_signature(): void
    {
        // Bind only to an ephemeral loopback port. No live subscriber session is involved.
        $responder = <<<'PHP'
            $socket = stream_socket_server('udp://127.0.0.1:0', $errno, $error, STREAM_SERVER_BIND);
            echo stream_socket_get_name($socket, false), PHP_EOL;
            flush();
            foreach (['fixture-radius-key', 'incorrect-key'] as $key) {
                $packet = stream_socket_recvfrom($socket, 4096, 0, $peer);
                $requestAuth = substr($packet, 4, 16);
                $expected = md5(substr($packet, 0, 4).str_repeat("\0", 16).substr($packet, 20).'fixture-radius-key', true);
                if (!hash_equals($expected, $requestAuth)) { exit(2); }
                $header = pack('CCn', 45, ord($packet[1]), 20);
                stream_socket_sendto($socket, $header.md5($header.$requestAuth.$key, true), 0, $peer);
            }
            PHP;
        $server = new \Symfony\Component\Process\Process([PHP_BINARY, '-r', $responder]);
        $server->setTimeout(8);
        $server->start();
        try {
            $server->waitUntil(fn ($type, $output) => str_contains($output, '127.0.0.1:'));
            $port = parse_url('udp://'.trim($server->getOutput()), PHP_URL_PORT);
            $nas = new TenantNas(['nasname' => '127.0.0.1', 'coa_port' => $port, 'secret' => 'fixture-radius-key']);
            $probe = app(\App\Services\Network\RadiusCoaProbe::class);
            $this->assertSame('nak', $probe->check($nas));
            $this->assertSame('invalid_response', $probe->check($nas));
        } finally {
            $server->stop();
        }
    }

    public function test_tenant_admin_can_download_freeradius_clients_conf(): void
    {
        TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => '103.150.10.1',
            'shortname' => 'CORE_BRAS_01',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'radius_pwd_secure',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenantAdmin)
            ->get(route('tenant.network.nas.config'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $content = $response->getContent();
        $this->assertStringContainsString('client CORE_BRAS_01', $content);
        $this->assertStringContainsString('ipaddr = 103.150.10.1', $content);
        $this->assertStringContainsString('secret = "radius_pwd_secure"', $content);
        $this->assertStringContainsString('# CoA endpoint: 103.150.10.1:3799', $content);
    }

    public function test_tenant_isolation_prevents_access_to_other_tenant_nas(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Other ISP',
            'company_name' => 'Other ISP Ltd',
            'slug' => 'otherisp',
            'status' => 'active',
        ]);

        $otherNas = TenantNas::create([
            'tenant_id' => $otherTenant->id,
            'nasname' => '10.99.99.1',
            'shortname' => 'OTHER-NAS',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'other_secret',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        // Attempting to delete other tenant's NAS
        $response = $this->actingAs($this->tenantAdmin)
            ->delete(route('tenant.network.nas.destroy', $otherNas->id));

        $response->assertStatus(404);
        $this->assertDatabaseHas('tenant_nas', ['id' => $otherNas->id]);
    }

    public function test_missing_tenant_cannot_read_first_tenant_directory(): void
    {
        $this->tenantAdmin->update(['tenant_id' => null]);
        $this->actingAs($this->tenantAdmin)->getJson(route('tenant.network.nas'))->assertForbidden();
    }

    public function test_sync_failure_rolls_back_client_and_preserves_other_tenant(): void
    {
        $other = Tenant::create(['name' => 'Other', 'company_name' => 'Other ISP', 'slug' => 'other', 'status' => 'active']);
        \Illuminate\Support\Facades\DB::table('nas')->insert([
            'tenant_id' => $other->id, 'nasname' => '192.0.2.2', 'secret' => 'test-only',
        ]);
        $this->actingAs($this->tenantAdmin)->postJson(route('tenant.network.nas.store'), [
            'shortname' => 'probe', 'nasname' => '192.0.2.2', 'type' => 'other',
            'ports' => 1812, 'coa_port' => 3799, 'secret' => 'sensitive-test-value',
        ])->assertUnprocessable()->assertJsonValidationErrors('nas')->assertDontSee('sensitive-test-value');
        $this->assertDatabaseMissing('tenant_nas', ['nasname' => '192.0.2.2']);
        $this->assertDatabaseHas('nas', ['tenant_id' => $other->id, 'nasname' => '192.0.2.2']);
    }

    public function test_directory_permission_alone_cannot_export_or_diagnose(): void
    {
        \App\Models\TenantRole::create([
            'tenant_id' => $this->tenant->id, 'name' => 'nas_reader', 'display_name' => 'NAS reader',
            'permissions' => ['network.radius'], 'status' => 'active',
        ]);
        $this->tenantAdmin->update(['role' => 'nas_reader']);
        $this->actingAs($this->tenantAdmin)->getJson(route('tenant.network.nas.config'))->assertForbidden();
        $this->postJson(route('tenant.network.nas.test-coa', 1))->assertForbidden();
    }

    public function test_client_address_change_and_delete_revoke_old_sql_clients(): void
    {
        $data = ['shortname' => 'edge', 'nasname' => '192.0.2.1', 'type' => 'other',
            'ports' => 1812, 'coa_port' => 3799, 'secret' => 'test-shared-secret'];
        $this->actingAs($this->tenantAdmin)->post(route('tenant.network.nas.store'), $data)->assertSessionHas('success');
        $nas = TenantNas::firstOrFail();
        $data['nasname'] = '192.0.2.2';
        unset($data['secret']);
        $this->put(route('tenant.network.nas.update', $nas), $data)->assertSessionHas('success');
        $this->assertDatabaseMissing('nas', ['nasname' => '192.0.2.1']);
        $this->assertDatabaseHas('nas', ['nasname' => '192.0.2.2']);
        $this->delete(route('tenant.network.nas.destroy', $nas))->assertSessionHas('success');
        $this->assertDatabaseMissing('nas', ['nasname' => '192.0.2.2']);
        $this->assertDatabaseHas('tenant_activity_logs', ['event_type' => 'nas.deleted', 'actor_id' => $this->tenantAdmin->id]);
    }

    public function test_tenant_admin_can_delete_nas(): void
    {
        $nas = TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => '10.5.5.1',
            'shortname' => 'TEMP-NAS',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'temp_secret',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenantAdmin)
            ->delete(route('tenant.network.nas.destroy', $nas->id));

        $response->assertRedirect(route('tenant.network.nas'));
        $this->assertDatabaseMissing('tenant_nas', ['id' => $nas->id]);
    }

    public function test_nas_index_hides_unauthorized_action_buttons_and_supports_json_delete_guards(): void
    {
        $nas = TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'nasname' => $this->router->ip_address,
            'shortname' => 'LINKED-NAS',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'linked_secret_123',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        // Deleting a NAS linked to an active RADIUS/Hybrid router returns 422 JSON validation error
        $this->actingAs($this->tenantAdmin)
            ->deleteJson(route('tenant.network.nas.destroy', $nas->id))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nas');

        // Read-only role should not see Add / Export / Diagnose / Edit / Delete action controls
        \App\Models\TenantRole::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'nas_viewer',
            'display_name' => 'NAS Viewer',
            'permissions' => ['network.radius'],
            'status' => 'active',
        ]);
        $this->tenantAdmin->update(['role' => 'nas_viewer']);

        $page = $this->actingAs($this->tenantAdmin)->get(route('tenant.network.nas'));
        $page->assertOk();
        $page->assertDontSee(route('tenant.network.nas.create'));
        $page->assertDontSee(route('tenant.network.nas.config'));
        $page->assertDontSee(__('Test CoA Socket'));
        $page->assertDontSee(__('Edit NAS Client'));
        $page->assertDontSee(__('Delete NAS Client'));
    }

    public function test_tenant_admin_can_view_nas_details_page_without_leaking_secret_and_respects_tenant_isolation(): void
    {
        $nas = TenantNas::create([
            'tenant_id' => $this->tenant->id,
            'router_id' => $this->router->id,
            'nasname' => $this->router->ip_address,
            'shortname' => 'DETAIL-NAS-01',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'top_secret_nas_key_99',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenantAdmin)->get(route('tenant.network.nas.show', $nas->id));
        $response->assertOk();
        $response->assertSee('DETAIL-NAS-01');
        $response->assertSee($this->router->ip_address);
        $response->assertSee($this->router->name);
        $response->assertDontSee('top_secret_nas_key_99');

        $otherTenant = Tenant::create([
            'name' => 'Other ISP 2',
            'company_name' => 'Other ISP 2 Ltd',
            'slug' => 'otherisp2',
            'status' => 'active',
        ]);
        $otherNas = TenantNas::create([
            'tenant_id' => $otherTenant->id,
            'nasname' => '10.88.88.1',
            'shortname' => 'OTHER-DETAIL-NAS',
            'type' => 'mikrotik',
            'ports' => 1812,
            'secret' => 'other_secret',
            'coa_port' => 3799,
            'is_active' => true,
        ]);

        $this->actingAs($this->tenantAdmin)->get(route('tenant.network.nas.show', $otherNas->id))->assertNotFound();
    }
}
