<?php

namespace Tests\Unit;

use Tests\TestCase;

class CustomerUsernameTest extends TestCase
{
    public function test_bangla_name_is_transliterated_to_a_four_character_prefix(): void
    {
        $this->assertSame('mohx', customer_username_prefix('মোঃ রহিম'));
        $this->assertSame('rxxx', customer_username_prefix('র'));
    }

    public function test_bangladesh_mobile_numbers_are_normalized(): void
    {
        $this->assertSame('01711123456', normalize_bd_mobile('01711123456'));
        $this->assertSame('01711123456', normalize_bd_mobile('+8801711123456'));
        $this->assertSame('01711123456', normalize_bd_mobile('8801711123456'));
        $this->assertSame('01711123456', normalize_bd_mobile('01711-123456'));
        $this->assertSame('01711123456', normalize_bd_mobile('01711 123456'));
    }

    public function test_invalid_bangladesh_mobile_numbers_are_rejected(): void
    {
        $this->assertNull(normalize_bd_mobile('01111123456'));
        $this->assertNull(normalize_bd_mobile('0171112345'));
        $this->assertNull(normalize_bd_mobile('+88018111234567'));
    }

    public function test_business_username_formula_is_exact_and_deterministic(): void
    {
        $this->assertSame('salz952', customer_username_prefix('সালজার রহমান সাবু') . '952');
    }

    public function test_create_page_username_preview_matches_backend_first_word_rule(): void
    {
        $source = file_get_contents(resource_path('views/tenant/customers/create.blade.php'));

        $this->assertIsString($source);
        $this->assertStringContainsString("const firstWord = this.fullName.trim().split(/\\s+/u)[0] || '';", $source);
        $this->assertStringContainsString("'জ':'z'", $source);
        $this->assertStringContainsString("const prefix = (clean || 'user').padEnd(4, 'x').slice(0, 4);", $source);
        $this->assertStringContainsString("const suffix = String(this.customerId).replace(/\\D/g, '').slice(-3).padStart(3, '0');", $source);
    }
}
