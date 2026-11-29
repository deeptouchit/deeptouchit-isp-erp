<?php

namespace App\Console\Commands;

use App\Models\TicketAttachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateTicketAttachmentsCommand extends Command
{
    protected $signature = 'tickets:migrate-attachments
        {--execute : Copy legacy public files to private storage and update records}';

    protected $description = 'Audit and optionally migrate legacy public ticket attachments to private storage';

    public function handle(): int
    {
        $sourceDisk = Storage::disk('public');
        $targetDisk = Storage::disk('local');
        $summary = ['legacy' => 0, 'migrated' => 0, 'missing' => 0, 'skipped' => 0];

        TicketAttachment::query()->with('message')->chunkById(200, function ($attachments) use ($sourceDisk, $targetDisk, &$summary): void {
            foreach ($attachments as $attachment) {
                if (str_starts_with((string) $attachment->file_path, 'private-ticket-attachments/')) {
                    $summary['skipped']++;
                    continue;
                }

                $summary['legacy']++;
                $sourcePath = ltrim(preg_replace('#^(storage/|/)+#', '', (string) $attachment->file_path), '/');
                if (! $sourceDisk->exists($sourcePath)) {
                    $summary['missing']++;
                    continue;
                }

                if (! $this->option('execute')) {
                    continue;
                }

                $ticketId = $attachment->message?->support_ticket_id;
                if (! $ticketId) {
                    $summary['missing']++;
                    continue;
                }

                $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string) $attachment->file_name)) ?: 'attachment';
                $targetPath = "private-ticket-attachments/{$ticketId}/{$attachment->id}-{$safeName}";
                $targetDisk->put($targetPath, $sourceDisk->get($sourcePath));
                $attachment->forceFill(['file_path' => $targetPath])->save();
                $summary['migrated']++;
            }
        });

        $mode = $this->option('execute') ? 'Migration' : 'Dry run';
        $this->line("{$mode}: {$summary['legacy']} legacy, {$summary['migrated']} migrated, {$summary['missing']} missing, {$summary['skipped']} private/skipped.");

        return $summary['missing'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
