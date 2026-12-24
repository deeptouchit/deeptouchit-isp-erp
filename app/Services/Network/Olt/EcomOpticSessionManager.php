<?php

namespace App\Services\Network\Olt;

use InvalidArgumentException;

/** In-memory, tenant/OLT-scoped session boundary for test-only integration. */
final class EcomOpticSessionManager
{
    /** @var array<string, string> */
    private array $sessions = [];

    public function put(int|string $tenantId, int|string $oltId, string $token): void
    {
        if ($token === '') throw new InvalidArgumentException('Cannot store an empty ECOM token.');
        $this->sessions[$this->key($tenantId, $oltId)] = $token;
    }

    public function get(int|string $tenantId, int|string $oltId): ?string { return $this->sessions[$this->key($tenantId, $oltId)] ?? null; }
    public function forget(int|string $tenantId, int|string $oltId): void { unset($this->sessions[$this->key($tenantId, $oltId)]); }
    private function key(int|string $tenantId, int|string $oltId): string { return (string) $tenantId.':'.(string) $oltId; }
}
