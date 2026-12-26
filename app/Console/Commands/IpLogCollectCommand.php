<?php

namespace App\Console\Commands;

use App\Services\Network\IpLogParserService;
use Illuminate\Console\Command;

class IpLogCollectCommand extends Command
{
    protected $signature = 'ip-log:collect {--host=0.0.0.0} {--port=5514}';

    protected $description = 'Listen for MikroTik CGNAT/PPPoE syslog packets and store enabled tenant logs.';

    public function handle(IpLogParserService $parser): int
    {
        $host = (string) $this->option('host');
        $port = (int) $this->option('port');
        $address = "udp://{$host}:{$port}";

        $socket = @stream_socket_server($address, $errno, $errstr, STREAM_SERVER_BIND);
        if (! $socket) {
            $this->error("Failed to bind {$address}: [{$errno}] {$errstr}");

            return self::FAILURE;
        }

        $this->info("Listening for MikroTik Syslog on {$address} ...");

        while (true) {
            $peer = '';
            $packet = @stream_socket_recvfrom($socket, 8192, 0, $peer);
            if ($packet === false || $packet === '') {
                continue;
            }

            $sourceIp = explode(':', $peer)[0] ?? null;
            foreach (preg_split('/\r\n|\r|\n/', $packet) as $line) {
                if (trim($line) !== '') {
                    $parser->ingest($line, $sourceIp);
                }
            }
        }
    }
}
