<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\Olt\OltDriverManager;
use App\Services\Network\OltApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class OltDriverInventoryCommand extends Command
{
    protected $signature = 'network:olt-drivers {--tenant= : Limit results to a tenant ID} {--probe : Perform a read-only connection probe}';

    protected $description = 'Show non-secret OLT identity and resolved driver mapping';

    public function handle(OltDriverManager $manager, OltApiService $api): int
    {
        $columns = array_values(array_filter([
            'id', 'tenant_id', 'name', 'vendor', 'model', 'ip_address', 'web_username', 'web_password',
            Schema::hasColumn('tenant_olts', 'driver_key') ? 'driver_key' : null,
            Schema::hasColumn('tenant_olts', 'web_port') ? 'web_port' : null,
            Schema::hasColumn('tenant_olts', 'connection_type') ? 'connection_type' : null,
            'status',
        ]));
        $query = TenantOlt::query()->select($columns)->orderBy('tenant_id')->orderBy('id');

        if ($this->option('tenant')) {
            $query->where('tenant_id', (int) $this->option('tenant'));
        }

        $rows = $query->get()->map(function (TenantOlt $olt) use ($manager, $api): array {
            $row = [
                'id' => $olt->id,
                'tenant_id' => $olt->tenant_id,
                'name' => $olt->name,
                'vendor' => $olt->vendor,
                'model' => $olt->model,
                'driver_key' => $olt->driver_key,
                'resolved_driver' => $manager->driverKey($olt),
                'web_port' => $olt->web_port,
                'connection_type' => $olt->connection_type,
                'status' => $olt->status,
            ];
            if ($this->option('probe')) {
                $row['probe'] = $this->probe($olt, $api);
            }

            return $row;
        });

        $headers = ['ID', 'Tenant', 'Name', 'Vendor', 'Model', 'Configured', 'Resolved', 'Port', 'Type', 'Status'];
        if ($this->option('probe')) {
            $headers[] = 'Probe';
        }
        $this->table(
            $headers,
            $rows->map(fn (array $row): array => array_values($row))->all()
        );

        return self::SUCCESS;
    }

    private function probe(TenantOlt $olt, OltApiService $api): ?string
    {
        if (!$this->option('probe')) {
            return null;
        }

        $result = $api->testConnection(
            $olt->ip_address,
            (int) ($olt->web_port ?: 80),
            (string) ($olt->web_username ?: 'root'),
            (string) ($olt->decrypted_web_password ?: 'admin'),
            (string) ($olt->vendor ?: 'EPON OLT')
        );

        return !empty($result['success']) ? 'PASS' : 'FAIL';
    }
}
