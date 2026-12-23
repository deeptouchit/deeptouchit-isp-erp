<?php

namespace App\Services\Network\Olt;

class OltDriverComparisonService
{
    public function compare(array $legacy, array $parallel, bool $allowLiveStateVariance = false): array
    {
        $summary = [];
        foreach (['success', 'total_onus', 'online_onus', 'offline_onus'] as $field) {
            if ($allowLiveStateVariance && in_array($field, ['online_onus', 'offline_onus'], true) && ($legacy['total_onus'] ?? null) === ($parallel['total_onus'] ?? null)) continue;
            if (($legacy[$field] ?? null) !== ($parallel[$field] ?? null)) {
                $summary[$field] = ['legacy' => $legacy[$field] ?? null, 'parallel' => $parallel[$field] ?? null];
            }
        }

        $old = $this->index($legacy['onus'] ?? []); $new = $this->index($parallel['onus'] ?? []); $details = []; $staleRouterMac = []; $telemetryVariance = [];
        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $identity) {
            foreach (['status', 'rx_power_dbm', 'tx_power_dbm', 'distance_m', 'router_mac'] as $field) {
                if ($field === 'router_mac' && !empty($old[$identity][$field]) && empty($new[$identity][$field])) { $staleRouterMac[] = ['identity' => $identity, 'legacy' => $old[$identity][$field], 'parallel' => null]; continue; }
                $oldValue = $old[$identity][$field] ?? null; $newValue = $new[$identity][$field] ?? null;
                if ($allowLiveStateVariance && in_array($field, ['status', 'rx_power_dbm'], true)) { $telemetryVariance[] = ['identity' => $identity, 'field' => $field, 'legacy' => $oldValue, 'parallel' => $newValue]; continue; }
                if (in_array($field, ['rx_power_dbm', 'tx_power_dbm', 'distance_m'], true) && $oldValue !== null && $newValue !== null) { $telemetryVariance[] = ['identity' => $identity, 'field' => $field, 'legacy' => $oldValue, 'parallel' => $newValue]; continue; }
                if ((string) ($old[$identity][$field] ?? null) !== (string) ($new[$identity][$field] ?? null)) {
                    $details[] = ['identity' => $identity, 'field' => $field, 'legacy' => $old[$identity][$field] ?? null, 'parallel' => $new[$identity][$field] ?? null];
                }
            }
        }

        $oldKeys = array_keys($old); $newKeys = array_keys($new);
        return ['matches' => $summary === [] && $details === [], 'summary_differences' => $summary, 'onu_differences' => $details, 'stale_legacy_router_mac' => $staleRouterMac, 'telemetry_variance' => $telemetryVariance, 'stale_in_legacy' => array_values(array_diff($oldKeys, $newKeys)), 'new_in_parallel' => array_values(array_diff($newKeys, $oldKeys))];
    }

    private function index(array $rows): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $key = ($row['pon_port'] ?? '') . ':' . (int) ($row['onu_id'] ?? 0);
            if ($key !== ':0') $indexed[$key] = $row;
        }
        return $indexed;
    }
}
