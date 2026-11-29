<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\TenantAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class OwnerTicketsSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_reply_rolls_back_if_audit_fails(): void
    {
        $ticket = $this->ticketForOwnerReply();
        $this->mock(TenantAuditService::class)->shouldReceive('log')->once()
            ->andThrow(new RuntimeException('Test audit failure'));
        Notification::fake();

        $this->post(route('owner.tickets.reply', $ticket), ['message' => 'Test reply'])
            ->assertSessionHas('error');

        $this->assertSame('open', $ticket->refresh()->status);
        $this->assertFalse($ticket->messages()->exists());
        Notification::assertNothingSent();
    }

    public function test_reply_remains_saved_if_notification_fails(): void
    {
        $ticket = $this->ticketForOwnerReply();
        Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Test notification failure'));

        $this->post(route('owner.tickets.reply', $ticket), ['message' => 'Test reply'])
            ->assertSessionHas('success');

        $this->assertSame('answered', $ticket->refresh()->status);
        $this->assertSame('Test reply', $ticket->messages()->sole()->message);
        $this->assertDatabaseHas('tenant_activity_logs', [
            'tenant_id' => $ticket->tenant_id,
            'event_type' => 'owner_ticket_reply_sent',
        ]);
    }

    private function ticketForOwnerReply(): SupportTicket
    {
        $this->actingAs(User::factory()->create(['role' => 'owner', 'status' => 'active']));
        $tenant = Tenant::create(['name' => 'Ticket ISP', 'company_name' => 'Ticket ISP', 'slug' => 'ticket-isp', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'isp_admin', 'tenant_id' => $tenant->id]);

        return SupportTicket::create([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'ticket_no' => 'TICKET-TEST-01',
            'ticket_number' => 'TICKET-TEST-01',
            'subject' => 'Test subject',
            'status' => 'open',
        ]);
    }

    public function test_ticket_read_routes_are_capability_protected(): void
    {
        $this->assertRouteHas('owner.tickets.index', 'owner.capability:tickets.view');
        foreach (['owner.tickets.show', 'owner.tickets.attachments.download'] as $routeName) {
            $this->assertRouteHas($routeName, 'owner.capability:tickets.view');
        }
    }

    public function test_ticket_mutations_are_manage_protected(): void
    {
        foreach (['owner.tickets.reply', 'owner.tickets.status', 'owner.tickets.priority', 'owner.tickets.destroy'] as $routeName) {
            $this->assertRouteHas($routeName, 'owner.capability:tickets.manage');
        }
    }

    private function assertRouteHas(string $name, string $middleware): void
    {
        $route = Route::getRoutes()->getByName($name);
        $this->assertNotNull($route, "Route {$name} must exist.");
        $this->assertContains($middleware, $route->middleware());
    }
}
