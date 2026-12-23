<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\OltApiService;
use Illuminate\Console\Command;

class OltActivationSmokeCommand extends Command
{
    protected $signature = 'olt:activation-smoke {olt_id}';
    protected $description = 'Run one controlled activated-driver smoke sync';

    public function handle(OltApiService $api): int
    {
        $olt = TenantOlt::find($this->argument('olt_id')); if (!$olt) { $this->error('OLT not found.'); return self::FAILURE; }
        $result = $api->syncOlt($olt, 'activation-smoke');
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE));
        return !empty($result['success']) ? self::SUCCESS : self::FAILURE;
    }
}
