<?php

namespace Tests\Unit;

use App\Services\Network\Olt\EcomOpticIdentityParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EcomOpticIdentityParserTest extends TestCase
{
    public function test_parses_sanitized_sys_dev_info_identity(): void
    {
        $payload = file_get_contents(dirname(__DIR__).'/Fixtures/EcomOptic/sys_dev_info.json');

        $identity = EcomOpticIdentityParser::parse($payload);

        $this->assertSame('ECOM', $identity['vendor']);
        $this->assertSame('E08EP-4S+', $identity['model']);
        $this->assertSame('V1.1', $identity['hardware_version']);
        $this->assertSame('V3.4.81_261106', $identity['firmware_version']);
        $this->assertSame(751086000, $identity['uptime']);
        $this->assertSame(0, $identity['application_code']);
    }

    public function test_rejects_application_error_response(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EcomOpticIdentityParser::parse(['code' => 401, 'description' => 'unauthorized']);
    }

    public function test_rejects_invalid_json_and_missing_data(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticIdentityParser::parse('{invalid-json');
    }

    public function test_allows_optional_identity_fields_to_be_missing(): void
    {
        $identity = EcomOpticIdentityParser::parse(['code' => 0, 'data' => ['Model' => 'E08EP-4S+']]);

        $this->assertSame('E08EP-4S+', $identity['model']);
        $this->assertNull($identity['vendor']);
        $this->assertNull($identity['firmware_version']);
    }
}
