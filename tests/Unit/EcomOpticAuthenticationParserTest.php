<?php

namespace Tests\Unit;

use App\Services\Network\Olt\EcomOpticAuthenticationParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EcomOpticAuthenticationParserTest extends TestCase
{
    private function fixture(string $name): string { return file_get_contents(dirname(__DIR__).'/Fixtures/EcomOptic/'.$name); }

    public function test_parses_success_without_exposing_token(): void
    {
        $result = EcomOpticAuthenticationParser::parse($this->fixture('sys_login_success.json'));

        $this->assertSame(0, $result['application_code']);
        $this->assertSame(15, $result['level']);
        $this->assertFalse($result['first_login']);
        $this->assertSame('[REDACTED]', $result['token']);
        $this->assertArrayHasKey('DeviceOverview', $result['permissions']);
    }

    public function test_rejects_missing_token(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticAuthenticationParser::parse($this->fixture('sys_login_missing_token.json'));
    }

    public function test_rejects_first_login_required_state(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticAuthenticationParser::parse($this->fixture('sys_login_first_login.json'));
    }

    public function test_rejects_non_success_application_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticAuthenticationParser::parse(['code' => 401, 'description' => 'unauthorized', 'data' => []]);
    }
}
