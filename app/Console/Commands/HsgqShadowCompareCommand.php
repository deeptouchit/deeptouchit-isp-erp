<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\OltApiService;
use Illuminate\Console\Command;

class HsgqShadowCompareCommand extends Command
{
    protected $signature = 'olt:hsgq-shadow {olt_id : HSGQ OLT ID}';

    protected $description = 'Run a read-only HSGQ legacy-versus-parallel shadow comparison';

    public function handle(OltApiService $api): int
    {
        $olt = TenantOlt::find($this->argument('olt_id'));
        if (!$olt) {
            $this->error('OLT not found.');
            return self::FAILURE;
        }

        if (strtolower((string) $olt->driver_key) !== 'hsgq' && !str_contains(strtolower((string) $olt->vendor), 'hsgq')) {
            $this->error('The selected OLT is not mapped to HSGQ.');
            return self::FAILURE;
        }

        $legacy = [
            'success' => $olt->last_error === null,
            'total_onus' => (int) $olt->total_onus_count,
            'online_onus' => (int) $olt->online_onus_count,
            'offline_onus' => (int) $olt->offline_onus_count,
        ];

        $result = $api->shadowHsgqSync($olt, $legacy);
        $comparison = $result['comparison'];
        $plan = $result['plan'];
        $legacyOnus = $olt->onus()->get(['pon_port', 'onu_id', 'status', 'rx_power_dbm', 'distance_m', 'router_mac'])->toArray();
        $onuComparison = app(\App\Services\Network\Olt\HsgqDriver::class)
            ->compareOnuRecords($legacyOnus, $plan['onus']);

        $this->table(['Field', 'Legacy', 'Parallel'], [
            ['success', $legacy['success'] ? 'true' : 'false', $plan['success'] ? 'true' : 'false'],
            ['total_onus', $legacy['total_onus'], $plan['total_onus']],
            ['online_onus', $legacy['online_onus'], $plan['online_onus']],
            ['offline_onus', $legacy['offline_onus'], $plan['offline_onus']],
        ]);
        $this->line('write_performed: '.($result['write_performed'] ? 'true' : 'false'));

        if (!$comparison['matches']) {
            $this->error(json_encode($comparison['differences'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            if (!$onuComparison['matches']) {
                $this->error(json_encode($onuComparison['differences'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }
            return self::FAILURE;
        }

        $this->info('HSGQ shadow comparison passed.');
        return self::SUCCESS;
    }
}
