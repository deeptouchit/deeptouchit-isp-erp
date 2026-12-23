<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class OltActivationCommand extends Command
{
    protected $signature = 'olt:activation {state : on or off} {olt_id : OLT ID}';
    protected $description = 'Enable or rollback verified OLT driver dispatch';

    public function handle(): int
    {
        $state = strtolower((string) $this->argument('state'));
        if (!in_array($state, ['on', 'off'], true)) { $this->error('State must be on or off.'); return self::INVALID;
        }
        Cache::forever('olt-driver-activation:'.$this->argument('olt_id'), $state === 'on');
        $this->info('OLT '.$this->argument('olt_id').' driver activation: '.$state);
        return self::SUCCESS;
    }
}
