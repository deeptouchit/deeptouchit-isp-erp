<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantResellerRecharge;
use App\Models\TenantResellerWalletTransaction;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResellerAccountsPermissionsAndScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseller_collector_is_blocked_from_reseller_accounts_routes(): void
    {
        [$tenant, $resellerA] = $this->seedFixture();

        $collector = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $resellerA->id,
            'role' => 'reseller_collector',
            'status' => 'active',
        ]);

        $this->actingAs($collector)->getJson(route('tenant.resellers.wallets'))->assertForbidden();
        $this->actingAs($collector)->getJson(route('tenant.resellers.recharge'))->assertForbidden();
        $this->actingAs($collector)->getJson(route('tenant.resellers.ledger'))->assertForbidden();
    }

    public function test_reseller_admin_wallets_are_scoped_and_cannot_self_adjust_or_set_credit_limit(): void
    {
        [$tenant, $resellerA, $resellerB] = $this->seedFixture();

        TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'portal_partner_admin',
            'display_name' => 'Portal Partner Admin',
            'permissions' => [
                'resellers.wallet_access', 'resellers.wallet',
                'resellers.recharge_access', 'resellers.recharge', 'resellers.recharge_create',
                'resellers.ledger_access', 'resellers.ledger', 'resellers.ledger_export',
            ],
            'is_active' => true,
        ]);

        $resellerAdmin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $resellerA->id,
            'role' => 'portal_partner_admin',
            'status' => 'active',
        ]);

        $this->actingAs($resellerAdmin)
            ->get(route('tenant.resellers.wallets'))
            ->assertOk()
            ->assertSee($resellerA->name)
            ->assertDontSee($resellerB->name);

        $this->actingAs($resellerAdmin)
            ->postJson(route('tenant.resellers.wallets.adjust'), [
                'reseller_id' => $resellerA->id,
                'type' => 'CREDIT',
                'amount' => 500,
            ])
            ->assertForbidden();

        $this->actingAs($resellerAdmin)
            ->postJson(route('tenant.resellers.wallets.credit-limit'), [
                'reseller_id' => $resellerA->id,
                'credit_limit' => 5000,
            ])
            ->assertForbidden();
        $this->actingAs($resellerAdmin)
            ->postJson(route('tenant.resellers.adjust-wallet', $resellerA->id), ['type' => 'credit', 'amount' => 50])
            ->assertForbidden();
    }

    public function test_view_only_staff_cannot_create_or_approve_recharges(): void
    {
        [$tenant, $resellerA] = $this->seedFixture();

        TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'finance_viewer',
            'display_name' => 'Finance Viewer',
            'permissions' => ['resellers.recharge_access', 'resellers.recharge', 'resellers.wallet_access', 'resellers.ledger_access', 'resellers.ledger'],
            'is_active' => true,
        ]);

        $viewer = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => null,
            'role' => 'finance_viewer',
            'status' => 'active',
        ]);

        $this->actingAs($viewer)->get(route('tenant.resellers.recharge'))->assertOk();
        $this->actingAs($viewer)->postJson(route('tenant.resellers.adjust-wallet', $resellerA->id), [
            'type' => 'credit', 'amount' => 50,
        ])->assertForbidden();
        $this->actingAs($viewer)->get(route('tenant.resellers.ledger'))->assertOk();
        $this->actingAs($viewer)->postJson(route('tenant.resellers.recharge.store'), ['amount' => 500])->assertForbidden();
        $this->actingAs($viewer)->postJson(route('tenant.resellers.recharge.online'), ['amount' => 500])->assertForbidden();
        $this->actingAs($viewer)->getJson(route('tenant.resellers.recharge.print'))->assertForbidden();
        $this->actingAs($viewer)->getJson(route('tenant.resellers.recharge.export'))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('tenant.resellers.recharge.approve', 1))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('tenant.resellers.recharge.reject', 1), ['reason' => 'No'])->assertForbidden();

        // Reseller portal viewer without button permissions should not see the 4 header buttons
        TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'portal_recharge_viewer',
            'display_name' => 'Portal Recharge Viewer',
            'permissions' => ['resellers.recharge_access', 'resellers.recharge'],
            'is_active' => true,
        ]);
        $portalViewer = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $resellerA->id,
            'role' => 'portal_recharge_viewer',
            'status' => 'active',
        ]);
        $this->actingAs($portalViewer)->get(route('tenant.resellers.recharge'))
            ->assertOk()
            ->assertDontSee('Online Recharge')
            ->assertDontSee('Manual Deposit')
            ->assertDontSee('Print Statement')
            ->assertDontSee('Export CSV');
        $this->actingAs($portalViewer)->postJson(route('tenant.resellers.recharge.online'), ['amount' => 500])->assertForbidden();
        $this->actingAs($portalViewer)->getJson(route('tenant.resellers.recharge.print'))->assertForbidden();
        $this->actingAs($portalViewer)->getJson(route('tenant.resellers.recharge.export'))->assertForbidden();
    }

    public function test_online_recharge_adds_five_bdt_gateway_fee_and_renders_modal_breakdown(): void
    {
        [$tenant, $resellerA] = $this->seedFixture();

        TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'portal_online_recharger',
            'display_name' => 'Portal Online Recharger',
            'permissions' => ['resellers.recharge_access', 'resellers.recharge', 'resellers.recharge_online', 'resellers.recharge_create'],
            'is_active' => true,
        ]);

        $resellerUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $resellerA->id,
            'role' => 'portal_online_recharger',
            'status' => 'active',
        ]);

        $this->actingAs($resellerUser)
            ->get(route('tenant.resellers.recharge'))
            ->assertOk()
            ->assertSee('Online Wallet Recharge')
            ->assertSee('Online Gateway Charge')
            ->assertSee('Total Payable')
            ->assertSee('onlineFee: 5');

        $this->assertSame(5.00, \App\Http\Controllers\Tenant\Reseller\ResellerRechargeController::ONLINE_RECHARGE_FEE);
    }

    public function test_isp_admin_can_export_print_and_view_ledger_and_portal_filter_toolbars_render(): void
    {
        [$tenant, $resellerA, , $ispAdmin] = $this->seedFixture();

        $trx = TenantResellerWalletTransaction::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $resellerA->id,
            'trx_id' => 'TRX-LEDGER-001',
            'type' => 'CREDIT',
            'amount' => 250,
            'balance_before' => 0,
            'balance_after' => 250,
            'payment_method' => 'CASH',
            'created_by' => $ispAdmin->id,
        ]);

        $this->actingAs($ispAdmin)->get(route('tenant.resellers.wallets'))->assertOk()->assertSee('reseller-wallets-filter-form');
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.wallets', ['balance_status' => 'healthy']))
            ->assertOk()->assertViewHas('resellers', fn ($rows) => $rows->total() === 2);
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.recharge'))->assertOk()->assertSee('reseller-recharge-filter-form');
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.ledger'))->assertOk()->assertSee('reseller-ledger-filter-form');
        $this->actingAs($ispAdmin)->getJson(route('tenant.resellers.ledger.show', $trx->id))->assertOk()->assertJsonPath('data.trx_id', 'TRX-LEDGER-001');
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.ledger.export'))->assertOk();
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.ledger.print'))->assertOk();
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.recharge.export'))->assertOk();
        $this->actingAs($ispAdmin)->get(route('tenant.resellers.recharge.print'))->assertOk();
    }

    public function test_wallet_adjustments_respect_credit_limit_and_audit_optional_fields(): void
    {
        [$tenant, $reseller, , $admin] = $this->seedFixture();
        $reseller->update(['wallet_balance' => 50, 'credit_limit' => 100]);
        $this->actingAs($admin);

        $this->postJson(route('tenant.resellers.wallets.adjust'), [
            'reseller_id' => $reseller->id, 'type' => 'DEBIT', 'amount' => 151,
        ])->assertUnprocessable();
        $this->assertSame(50.0, (float) $reseller->fresh()->wallet_balance);
        $this->assertDatabaseCount('tenant_reseller_wallet_transactions', 0);

        $this->postJson(route('tenant.resellers.wallets.adjust'), [
            'reseller_id' => $reseller->id, 'type' => 'DEBIT', 'amount' => 120,
        ])->assertOk()->assertJsonPath('new_balance', -70);
        $this->assertDatabaseHas('tenant_reseller_wallet_transactions', [
            'reseller_id' => $reseller->id, 'type' => 'DEBIT', 'amount' => 120, 'payment_method' => 'Cash',
        ]);
        $this->assertDatabaseHas('tenant_activity_logs', [
            'tenant_id' => $tenant->id, 'event_type' => 'RESELLER_WALLET_ADJUSTED',
        ]);

        $this->postJson(route('tenant.resellers.wallets.credit-limit'), [
            'reseller_id' => $reseller->id, 'credit_limit' => 50,
        ])->assertUnprocessable();
        $this->assertSame(100.0, (float) $reseller->fresh()->credit_limit);

        $this->postJson(route('tenant.resellers.wallets.adjust'), [
            'reseller_id' => $reseller->id, 'type' => 'SET', 'amount' => 0,
        ])->assertOk()->assertJsonPath('new_balance', 0);
        $this->assertDatabaseCount('tenant_reseller_wallet_transactions', 2);
        $this->postJson(route('tenant.resellers.wallets.credit-limit'), [
            'reseller_id' => $reseller->id, 'credit_limit' => 20,
        ])->assertOk();
        $this->assertDatabaseHas('tenant_activity_logs', [
            'tenant_id' => $tenant->id, 'event_type' => 'RESELLER_WALLET_CREDIT_LIMIT_UPDATED',
        ]);
    }

    public function test_wallet_write_permissions_are_independent(): void
    {
        [$tenant, $reseller] = $this->seedFixture();

        $role = TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'wallet_operator',
            'display_name' => 'Wallet Operator',
            'permissions' => ['resellers.wallet_access', 'resellers.wallet'],
            'status' => 'active',
        ]);
        $operator = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => null,
            'role' => 'wallet_operator',
            'status' => 'active',
        ]);

        $this->actingAs($operator)->get(route('tenant.resellers.wallets'))->assertOk();
        $this->postJson(route('tenant.resellers.wallets.adjust'), [
            'reseller_id' => $reseller->id, 'type' => 'CREDIT', 'amount' => 10,
        ])->assertForbidden();
        $this->postJson(route('tenant.resellers.wallets.credit-limit'), [
            'reseller_id' => $reseller->id, 'credit_limit' => 100,
        ])->assertForbidden();
        $this->postJson(route('tenant.resellers.adjust-wallet', $reseller->id), [
            'type' => 'credit', 'amount' => 10,
        ])->assertForbidden();

        $role->update(['permissions' => ['resellers.wallet_access', 'resellers.wallet_adjust']]);
        $this->postJson(route('tenant.resellers.wallets.adjust'), [
            'reseller_id' => $reseller->id, 'type' => 'CREDIT', 'amount' => 10,
        ])->assertOk();
        $this->postJson(route('tenant.resellers.wallets.credit-limit'), [
            'reseller_id' => $reseller->id, 'credit_limit' => 100,
        ])->assertForbidden();

        $role->update(['permissions' => ['resellers.wallet_access', 'resellers.wallet_credit_limit']]);
        $this->postJson(route('tenant.resellers.wallets.adjust'), [
            'reseller_id' => $reseller->id, 'type' => 'CREDIT', 'amount' => 10,
        ])->assertForbidden();
        $this->postJson(route('tenant.resellers.wallets.credit-limit'), [
            'reseller_id' => $reseller->id, 'credit_limit' => 100,
        ])->assertOk();
    }

    public function test_wallet_permission_migration_preserves_isp_grants_without_granting_reseller_roles(): void
    {
        [$tenant] = $this->seedFixture();
        $manager = TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'isp_manager',
            'display_name' => 'ISP Manager',
            'permissions' => ['resellers.wallet_access', 'resellers.wallet'],
            'status' => 'active',
        ]);
        $reseller = TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'reseller_manager',
            'display_name' => 'Reseller Manager',
            'permissions' => ['resellers.wallet_access', 'resellers.wallet'],
            'status' => 'active',
        ]);

        $migration = require database_path('migrations/2026_12_11_000001_split_reseller_wallet_write_permissions.php');
        $migration->up();

        $this->assertContains('resellers.wallet_adjust', $manager->fresh()->permissions);
        $this->assertContains('resellers.wallet_credit_limit', $manager->fresh()->permissions);
        $this->assertNotContains('resellers.wallet_adjust', $reseller->fresh()->permissions);
        $this->assertNotContains('resellers.wallet_credit_limit', $reseller->fresh()->permissions);
    }

    private function seedFixture(): array
    {
        $tenant = Tenant::create([
            'name' => 'Reseller Accounts ISP',
            'company_name' => 'Reseller Accounts ISP',
            'slug' => 'reseller-accounts-' . Str::lower(Str::random(5)),
            'status' => 'active',
        ]);

        $resellerA = TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Alpha Partner',
            'code' => 'RES-A',
            'mobile' => '01710000101',
            'wallet_balance' => 1000,
            'commission_rate' => 30,
            'status' => 'active',
        ]);

        $resellerB = TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Beta Partner',
            'code' => 'RES-B',
            'mobile' => '01710000102',
            'wallet_balance' => 2000,
            'commission_rate' => 25,
            'status' => 'active',
        ]);

        $ispAdmin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => null,
            'role' => 'isp_admin',
            'status' => 'active',
        ]);

        return [$tenant, $resellerA, $resellerB, $ispAdmin];
    }
}
