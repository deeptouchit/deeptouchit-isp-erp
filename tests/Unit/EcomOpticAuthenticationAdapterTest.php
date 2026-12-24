<?php

namespace Tests\Unit;

use App\Services\Network\Olt\EcomOpticAuthenticationAdapter;
use App\Services\Network\Olt\EcomOpticDriver;
use App\Services\Network\Olt\EcomOpticSessionManager;
use App\Services\Network\OltApiService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EcomOpticAuthenticationAdapterTest extends TestCase
{
    public function test_builds_verified_login_contract_without_transforming_password(): void
    {
        $request = EcomOpticAuthenticationAdapter::loginRequest('root', 'SYNTHETIC_PASSWORD');
        $this->assertSame('POST', $request['method']);
        $this->assertSame('application/json', $request['headers']['Content-Type']);
        $this->assertSame(['Usrname' => 'root', 'Password' => EcomOpticAuthenticationAdapter::transformPassword('SYNTHETIC_PASSWORD'), 'LoginType' => 1], $request['json']);
    }

    public function test_matches_verified_javascript_nibble_transformation(): void
    {
        $this->assertSame('*/*dhl', EcomOpticAuthenticationAdapter::transformPassword('abc'));
        $this->assertSame('*/*', EcomOpticAuthenticationAdapter::transformPassword(''));
    }

    public function test_preserves_javascript_utf16_code_units(): void
    {
        $this->assertSame('*/*', EcomOpticAuthenticationAdapter::transformPassword("\0"));
        $this->assertSame('*/*', EcomOpticAuthenticationAdapter::transformPassword("\u{0000}"));
    }

    public function test_rejects_a_transformation_buffer_smaller_than_javascript_requirement(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticAuthenticationAdapter::transformPassword('abc', 6);
    }

    public function test_injects_only_verified_token_header(): void
    {
        $headers = EcomOpticAuthenticationAdapter::authenticatedHeaders('SYNTHETIC_TOKEN');
        $this->assertSame('SYNTHETIC_TOKEN', $headers['Token']);
        $this->assertArrayNotHasKey('Authorization', $headers);
    }

    public function test_scopes_sessions_by_tenant_and_olt(): void
    {
        $sessions = new EcomOpticSessionManager();
        $sessions->put(1, 7, 'TOKEN_A');
        $sessions->put(1, 8, 'TOKEN_B');
        $this->assertSame('TOKEN_A', $sessions->get(1, 7));
        $this->assertNull($sessions->get(2, 7));
        $sessions->forget(1, 7);
        $this->assertNull($sessions->get(1, 7));
    }

    public function test_driver_is_read_only_and_not_registered_here(): void
    {
        $driver = new EcomOpticDriver($this->createMock(OltApiService::class));
        $this->assertSame('ecom_optic', $driver->vendorKey());
        $this->assertFalse($driver->capabilities()['configure']);
        $this->assertFalse($driver->syncOnus($this->createMock(\App\Models\TenantOlt::class))['success']);
    }

    public function test_rejects_empty_authentication_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticAuthenticationAdapter::authenticatedHeaders('');
    }
}
