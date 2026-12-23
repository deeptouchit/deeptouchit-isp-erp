<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\Olt\OltDriverComparisonService;
use App\Services\Network\Olt\OltDriverManager;
use App\Services\Network\OltApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class OltDriverCompareCommand extends Command
{
    protected $signature = 'olt:driver-compare {olt_id} {driver_key : Parallel driver key}';
    protected $description = 'Capture legacy sync inside rollback and compare it with a parallel driver';

    public function handle(OltApiService $api, OltDriverManager $manager, OltDriverComparisonService $comparison): int
    {
        $olt = TenantOlt::find($this->argument('olt_id')); if (!$olt) { $this->error('OLT not found.'); return self::FAILURE; }
        $legacy = []; $legacyRows = [];
        DB::beginTransaction();
        try {
            $legacy = $api->syncOlt($olt, 'shadow-legacy');
            $legacyRows = TenantOnu::where('olt_id', $olt->id)->get()->map(fn (TenantOnu $onu) => $onu->only(['pon_port','onu_id','status','rx_power_dbm','tx_power_dbm','distance_m','router_mac']))->all();
        } finally { DB::rollBack(); }
        $driver = $manager->resolveKey($this->argument('driver_key')); $plan = $driver->buildSyncPlan($olt, $driver->collectSnapshot($olt));
        $result = $comparison->compare($legacy + ['onus' => $legacyRows], $plan, $driver->vendorKey() === 'hsgq');
        $this->line('write_performed: false (legacy transaction rolled back)');
        $this->line(sprintf('comparison_matches=%s summary_mismatches=%d onu_mismatches=%d stale_legacy=%d new_parallel=%d', $result['matches'] ? 'true' : 'false', count($result['summary_differences']), count($result['onu_differences']), count($result['stale_in_legacy']), count($result['new_in_parallel'])));
        $this->line('mismatch_fields='.json_encode(collect($result['onu_differences'])->countBy('field')->all()));
        $this->line('mismatch_identities='.json_encode(collect($result['onu_differences'])->groupBy('field')->map(fn ($rows) => collect($rows)->pluck('identity')->unique()->values()->all())->all()));
        $this->line('router_mac_details='.json_encode(collect($result['onu_differences'])->where('field', 'router_mac')->values()->all()));
        $this->line(json_encode(['driver' => $driver->vendorKey(), 'legacy' => $legacy, 'parallel' => $plan, 'comparison' => $result], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $result['matches'] ? self::SUCCESS : self::FAILURE;
    }
}
