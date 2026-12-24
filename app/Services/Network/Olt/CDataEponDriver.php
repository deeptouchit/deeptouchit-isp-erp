<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;

/** C-DATA EPON driver using the verified DN-10G FastCGI request flow. */
final class CDataEponDriver extends FastCgiDriver
{
    public function vendorKey(): string
    {
        return 'c_data_epon';
    }

    public function supports(TenantOlt $olt): bool
    {
        return (string) $olt->ip_address === '103.166.47.244'
            && (int) $olt->web_port === 874
            && str_contains(strtolower((string) $olt->model), 'fd1304e');
    }

    public function syncOnus(TenantOlt $olt): array
    {
        $result = parent::syncOnus($olt);
        if (!($result['success'] ?? false)) return $result;

        $system = $this->request($olt, 'sys_dev_info') ?: [];
        $management = $this->request($olt, 'sys_dev_mng') ?: [];
        if ($system || $management) {
            $olt->update([
                'model' => $system['Model'] ?? $system['SysName'] ?? $olt->model,
                'vendor' => $system['Vendor'] ?? $olt->vendor,
                'serial_number' => $system['SnNum'] ?? $olt->serial_number,
                'mac_address' => $system['DevMacAddr'] ?? $olt->mac_address,
                'hardware_version' => $system['Hardware'] ?? $olt->hardware_version,
                'firmware_version' => $system['Firmware'] ?? $olt->firmware_version,
                'uptime' => isset($system['Uptime']) ? $this->formatUptime((int) $system['Uptime']) : $olt->uptime,
                'cpu_load' => isset($management['CpuUsage']) ? (int) round((float) $management['CpuUsage']) : $olt->cpu_load,
                'memory_usage' => isset($management['RamUsage']) ? (int) round((float) $management['RamUsage']) : $olt->memory_usage,
                'temperature' => isset($management['Temp']['Temperature']) ? (float) $management['Temp']['Temperature'] : $olt->temperature,
            ]);
        }

        return $result + ['device_info' => 'updated'];
    }

    private function formatUptime(int $milliseconds): string
    {
        $seconds = intdiv($milliseconds, 1000);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        return "{$days}d {$hours}h {$minutes}m";
    }
}
