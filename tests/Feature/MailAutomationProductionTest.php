<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MailAutomationProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_smtp_health_command_records_a_failed_check_when_not_configured(): void
    {
        $exitCode = Artisan::call('mail:check-health', ['--attempts' => 1, '--timeout' => 1]);

        $this->assertSame(1, $exitCode);
        $this->assertDatabaseHas('owner_mail_test_logs', [
            'recipient' => 'scheduled-health-check',
            'host' => 'not-configured',
            'success' => false,
        ]);
    }

    public function test_smtp_health_schedule_is_periodic_and_prevents_overlap(): void
    {
        Setting::set('mail_host', 'smtp.example.test', 'smtp');
        Setting::set('mail_port', '587', 'smtp');

        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn ($scheduled) => str_contains($scheduled->command ?? '', 'mail:check-health'));

        $this->assertNotNull($event);
        $this->assertSame('*/30 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
