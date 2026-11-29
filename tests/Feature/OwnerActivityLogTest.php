<?php

namespace Tests\Feature;

use App\Models\TenantActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtered_export_and_clear_audit_respect_owner_capabilities(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'owner_capabilities' => ['activity-logs.view'],
        ]);
        $log = TenantActivityLog::create([
            'event_type' => 'sample',
            'description' => '=sample',
            'actor_type' => 'owner',
            'actor_name' => 'Sample actor',
        ]);
        TenantActivityLog::create(['event_type' => 'excluded', 'description' => 'Excluded row', 'actor_type' => 'owner']);

        $response = $this->actingAs($owner)->get(route('owner.activity-logs.export', ['event_type' => 'sample']));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=sample", $csv);
        $this->assertStringNotContainsString('Excluded row', $csv);
        $this->delete(route('owner.activity-logs.clear'))->assertForbidden();
        $this->assertDatabaseHas('tenant_activity_logs', ['id' => $log->id]);

        $owner->update(['owner_capabilities' => ['activity-logs.view', 'activity-logs.manage']]);
        $this->actingAs($owner->fresh())->delete(route('owner.activity-logs.clear'))->assertRedirect();
        $this->delete(route('owner.activity-logs.clear'))->assertRedirect();
        $this->assertDatabaseMissing('tenant_activity_logs', ['id' => $log->id]);
        $this->assertSame(2, TenantActivityLog::where('event_type', 'activity_logs_cleared')->where('actor_id', $owner->id)->count());
    }
}
