<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\Olt\OltDriverManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class OltDriverInventoryCommand extends Command
{
    protected $signature = 'network:olt-drivers {--tenant= : Limit results to a tenant ID}';

    protected $description = 'Show non-secret OLT identity and resolved driver mapping';

    public function handle(OltDriverManager $manager): int
    {
        $columns = array_values(array_filter([
            'id', 'tenant_id', 'name', 'vendor', 'model',
            Schema::hasColumn('tenant_olts', 'driver_key') ? 'driver_key' : null,
            Schema::hasColumn('tenant_olts', 'web_port') ? 'web_port' : null,
            Schema::hasColumn('tenant_olts', 'connection_type') ? 'connection_type' : null,
            'status',
        ]));
        $query = TenantOlt::query()->select($columns)->orderBy('tenant_id')->orderBy('id');

        if ($this->option('tenant')) {
            $query->where('tenant_id', (int) $this->option('tenant'));
        }

        $rows = $query->get()->map(function (TenantOlt $olt) use ($manager): array {
            return [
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
        });

        $this->table(
            ['ID', 'Tenant', 'Name', 'Vendor', 'Model', 'Configured', 'Resolved', 'Port', 'Type', 'Status'],
            $rows->map(fn (array $row): array => array_values($row))->all()
        );

        return self::SUCCESS;
    }
}
