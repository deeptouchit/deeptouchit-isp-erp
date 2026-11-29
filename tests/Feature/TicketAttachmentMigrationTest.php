<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAttachmentMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_public_attachment_requires_execute_and_moves_to_private_storage(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $tenant = Tenant::create([
            'name' => 'Attachment ISP',
            'company_name' => 'Attachment ISP Ltd',
            'slug' => 'attachment-isp',
            'status' => 'active',
        ]);
        $ticket = SupportTicket::create([
            'tenant_id' => $tenant->id,
            'ticket_no' => 'ATT-001',
            'ticket_number' => 'ATT-001',
            'subject' => 'Legacy attachment',
            'status' => 'open',
            'priority' => 'medium',
        ]);
        $message = TicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'owner',
            'message' => 'Attachment test',
            'is_internal_note' => false,
        ]);
        Storage::disk('public')->put('tickets/ATT-001.txt', 'private test content');
        $attachment = TicketAttachment::create([
            'ticket_message_id' => $message->id,
            'file_name' => 'report.txt',
            'file_path' => 'tickets/ATT-001.txt',
            'file_type' => 'txt',
            'file_size' => 20,
        ]);

        $this->assertSame(0, Artisan::call('tickets:migrate-attachments'));
        $this->assertSame('tickets/ATT-001.txt', $attachment->fresh()->file_path);

        $this->assertSame(0, Artisan::call('tickets:migrate-attachments', ['--execute' => true]));
        $migrated = $attachment->fresh();
        $this->assertStringStartsWith('private-ticket-attachments/'.$ticket->id.'/', $migrated->file_path);
        Storage::disk('local')->assertExists($migrated->file_path);
        $this->assertSame('local', $migrated->disk());
    }
}
