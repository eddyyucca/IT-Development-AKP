<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class NumHelperTest extends TestCase
{
    public function test_round_numbers_keep_their_zeros(): void
    {
        foreach ([[50, 0, '50'], [100, 0, '100'], [10, 0, '10'], [20.4, 0, '20'], [0, 0, '0'], [50.2, 1, '50,2'], [50.0, 1, '50'], [4.30, 1, '4,3'], [1250, 0, '1.250'], [null, 1, '-']] as [$in, $dec, $out]) {
            $this->assertSame($out, num($in, $dec), "num($in, $dec)");
        }
    }
}
