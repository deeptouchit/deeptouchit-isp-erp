<?php

namespace App\Console\Commands;

use App\Models\TenantRouter;
use App\Services\Network\MikrotikApiService;
use Illuminate\Console\Command;

class InspectMikrotikNatCommand extends Command
{
    protected $signature = 'network:mikrotik-nat {--router= : Router ID} {--port=8081 : Destination port filter}';
    protected $description = 'Read-only inspection of MikroTik NAT and forward rules';

    public function handle(MikrotikApiService $api): int
    {
        $query = TenantRouter::query()->orderBy('id');
        if ($this->option('router')) $query->whereKey((int) $this->option('router'));

        foreach ($query->get() as $router) {
            $this->line("Router {$router->id} ({$router->name})");
            $result = $api->inspectNatRules($router);
            if (empty($result['success'])) {
                $this->error($result['message'] ?? 'RouterOS inspection failed.');
                continue;
            }
            $port = (string) $this->option('port');
            $rows = collect($result['nat'] ?? [])->filter(fn (array $row): bool =>
                $port === '' || str_contains((string) ($row['dst-port'] ?? ''), $port) || str_contains((string) ($row['to-ports'] ?? ''), $port)
            );
            $this->table(['ID', 'Chain', 'Action', 'Protocol', 'Dst', 'To Address', 'To Port', 'Disabled', 'Packets', 'Comment'], $rows->map(fn (array $row): array => [
                $row['.id'] ?? '', $row['chain'] ?? '', $row['action'] ?? '', $row['protocol'] ?? '',
                ($row['dst-address'] ?? '') . ':' . ($row['dst-port'] ?? ''), $row['to-addresses'] ?? '',
                $row['to-ports'] ?? '', $row['disabled'] ?? '', $row['packets'] ?? '', $row['comment'] ?? '',
            ])->values()->all());
        }

        return self::SUCCESS;
    }
}
