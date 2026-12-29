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

        $this->info("Listening for MikroTik Syslog on {$address} (batch mode) ...");

        $buffer = [];
        $batchSize = 100;
        $flushInterval = 1.0;
        $lastFlushAt = microtime(true);

        while (true) {
            $read = [$socket];
            $write = null;
            $except = null;
            $ready = @stream_select($read, $write, $except, 0, 200000);

            if ($ready > 0) {
                $peer = '';
                $packet = @stream_socket_recvfrom($socket, 8192, 0, $peer);
                if ($packet !== false && $packet !== '') {
                    $sourceIp = explode(':', $peer)[0] ?? null;
                    foreach (preg_split('/\r\n|\r|\n/', $packet) as $line) {
                        if (trim($line) !== '') {
                            $row = $parser->prepareRow($line, $sourceIp);
                            if ($row !== null) {
                                $buffer[] = $row;
                            }
                        }
                    }
                }
            }

            if ($buffer !== [] && (count($buffer) >= $batchSize || (microtime(true) - $lastFlushAt) >= $flushInterval)) {
                try {
                    $parser->flushBatch($buffer);
                } catch (\Throwable $e) {
                    $this->error('NAT log batch flush error: ' . $e->getMessage());
                }
                $buffer = [];
                $lastFlushAt = microtime(true);
            }
        }
    }
}
