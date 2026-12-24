<?php

namespace Database\Seeders;

use App\Models\OltDriver;
use App\Models\OltDriverModel;
use App\Models\OltDriverVendor;
use Illuminate\Database\Seeder;

class OltDriverCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['name' => 'HSGQ', 'driver_key' => 'hsgq', 'protocol' => 'HTTP', 'olt_type' => 'XPON'],
            ['name' => 'VSOL', 'driver_key' => 'vsol_https', 'protocol' => 'HTTPS', 'olt_type' => 'XPON'],
            ['name' => 'CoreLink', 'driver_key' => 'corelink', 'protocol' => 'FastCGI', 'olt_type' => 'EPON'],
            ['name' => 'DN Optic', 'driver_key' => 'dn_optic', 'protocol' => 'FastCGI', 'olt_type' => 'EPON'],
            ['name' => 'BDCOM', 'driver_key' => 'bdcom', 'protocol' => 'FastCGI', 'olt_type' => 'EPON'],
            ['name' => 'BDCOM', 'driver_key' => 'goahead_p3310d', 'driver_name' => 'BDCOM P3310D GoAhead Driver', 'protocol' => 'HTTP', 'olt_type' => 'EPON'],
            ['name' => 'Legacy CGI', 'driver_key' => 'legacy_cgi', 'protocol' => 'CGI', 'olt_type' => 'XPON'],
            ['name' => 'UniMars', 'driver_key' => 'unimars', 'protocol' => 'FastCGI', 'olt_type' => 'EPON'],
            ['name' => 'C DATA', 'driver_key' => 'c_data_epon', 'protocol' => 'FastCGI', 'olt_type' => 'EPON'],
            ['name' => 'ECOM EPON OLT', 'driver_key' => 'ecom_optic', 'protocol' => 'HTTPS', 'olt_type' => 'EPON'],
            ['name' => 'ECOM EPON OLT', 'driver_key' => 'ecom_cgi_https', 'driver_name' => 'ECOM CGI HTTPS Driver', 'protocol' => 'HTTPS', 'olt_type' => 'EPON'],
        ];

        foreach ($catalog as $item) {
            $vendor = OltDriverVendor::updateOrCreate(
                ['slug' => str($item['name'])->slug()],
                ['name' => $item['name'], 'is_active' => true]
            );

            $driver = OltDriver::updateOrCreate(
                ['driver_key' => $item['driver_key']],
                [
                    'vendor_id' => $vendor->id,
                    'name' => $item['driver_name'] ?? ($item['name'].' Driver'),
                    'driver_class' => $this->driverClass($item['driver_key']),
                    'management_protocol' => $item['protocol'],
                    'olt_type' => $item['olt_type'],
                    'capabilities' => $this->capabilities($item['driver_key']),
                    'is_verified' => true,
                    'is_active' => true,
                    'verified_at' => now(),
                ]
            );

            $knownModels = $this->knownModels($item['name'], $item['driver_key']);
            OltDriverModel::where('driver_id', $driver->id)
                ->whereNotIn('model_name', array_column($knownModels, 'name') ?: ['__none__'])
                ->delete();

            foreach ($knownModels as $model) {
                OltDriverModel::updateOrCreate(
                    ['driver_id' => $driver->id, 'model_name' => $model['name']],
                    [
                        'brand_name' => $item['name'],
                        'pon_port_count' => $model['ports'],
                        'pon_type' => $item['olt_type'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    private function driverClass(string $key): string
    {
        return match ($key) {
            'hsgq' => 'App\\Services\\Network\\Olt\\HsgqDriver',
            'vsol_https' => 'App\\Services\\Network\\Olt\\VsolDriver',
            'corelink' => 'App\\Services\\Network\\Olt\\CoreLinkDriver',
            'dn_optic' => 'App\\Services\\Network\\Olt\\DnOpticDriver',
            'bdcom' => 'App\\Services\\Network\\Olt\\BdcomDriver',
            'legacy_cgi' => 'App\\Services\\Network\\Olt\\LegacyCgiDriver',
            'unimars' => 'App\\Services\\Network\\Olt\\UnimarsDriver',
            'c_data_epon' => 'App\\Services\\Network\\Olt\\CDataEponDriver',
            'ecom_optic' => 'App\\Services\\Network\\Olt\\EcomOpticDriver',
            'goahead_p3310d' => 'App\\Services\\Network\\Olt\\GoAheadP3310DDriver',
            'ecom_cgi_https' => 'App\\Services\\Network\\Olt\\EcomCgiHttpsDriver',
        };
    }

    private function capabilities(string $key): array
    {
        return [
            'onu_inventory' => true,
            'status' => true,
            'optical_signal' => in_array($key, ['hsgq', 'vsol_https', 'corelink', 'dn_optic', 'bdcom', 'unimars'], true),
            'distance' => in_array($key, ['hsgq', 'vsol_https', 'corelink', 'dn_optic', 'bdcom', 'unimars'], true),
            'learned_mac' => in_array($key, ['hsgq', 'corelink', 'dn_optic', 'bdcom', 'unimars'], true),
            'reboot' => false,
            'configure' => false,
        ];
    }

    private function knownModels(string $vendor, string $driverKey): array
    {
        return match ($vendor) {
            'DN Optic' => [
                ['name' => 'DN08EP-EX-4S+', 'ports' => 4],
                ['name' => 'DN-10G', 'ports' => 8],
            ],
            'CoreLink' => [['name' => 'HA7302', 'ports' => null]],
            'C DATA' => [['name' => 'FD1304E-B1', 'ports' => 8]],
            'Legacy CGI' => [['name' => 'EPON OLT', 'ports' => 4]],
            'BDCOM' => $driverKey === 'goahead_p3310d' ? [['name' => 'P3310D', 'ports' => 4]] : [],
            'ECOM EPON OLT' => $driverKey === 'ecom_cgi_https' ? [['name' => 'E1208ES-4G-4S-4S+', 'ports' => 8]] : [['name' => 'E08EP-4S+', 'ports' => 8]],
            default => [],
        };
    }
}
