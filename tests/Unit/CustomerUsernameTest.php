<?php

namespace Tests\Unit;

use Tests\TestCase;

class CustomerUsernameTest extends TestCase
{
    public function test_bangla_name_is_transliterated_to_a_four_character_prefix(): void
    {
        $this->assertSame('mohr', customer_username_prefix('মোঃ রহিম'));
        $this->assertSame('rxxx', customer_username_prefix('র'));
    }
}
