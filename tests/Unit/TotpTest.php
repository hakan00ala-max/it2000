<?php

namespace Tests\Unit;

use App\Support\Mobile;
use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    public function test_rfc6238_vectors(): void
    {
        $s = Totp::base32Encode('12345678901234567890');
        $this->assertSame('94287082', Totp::code($s, 59, 8));
        $this->assertSame('07081804', Totp::code($s, 1111111109, 8));
        $this->assertSame('89005924', Totp::code($s, 1234567890, 8));
    }

    public function test_verify_window(): void
    {
        $s = Totp::generateSecret();
        $this->assertTrue(Totp::verify($s, Totp::code($s)));
        $this->assertTrue(Totp::verify($s, Totp::code($s, time() - 30)));
        $this->assertFalse(Totp::verify($s, Totp::code($s, time() - 300)));
    }

    public function test_mobile_normalize(): void
    {
        $this->assertSame('09121234567', Mobile::normalize('۰۹۱۲۱۲۳۴۵۶۷'));
        $this->assertSame('09121234567', Mobile::normalize('+98 912 123 4567'));
        $this->assertNull(Mobile::normalize('02141603'));
    }
}
