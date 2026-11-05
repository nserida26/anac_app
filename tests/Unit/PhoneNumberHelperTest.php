<?php

namespace Tests\Unit;

use App\Helpers\PhoneNumberHelper;
use PHPUnit\Framework\TestCase;

class PhoneNumberHelperTest extends TestCase
{
    /**
     * Les séparateurs de présentation sont retirés.
     */
    public function test_it_normalizes_spaces_and_separators()
    {
        $this->assertSame('+22212345678', PhoneNumberHelper::normalize('+222 12 34 56 78'));
        $this->assertSame('+22212345678', PhoneNumberHelper::normalize(' +222-12.34.56.78 '));
        $this->assertSame('+22212345678', PhoneNumberHelper::normalize('+222 (12) 34-56-78'));
    }

    /**
     * Les numéros composés de chiffres restent valides.
     */
    public function test_it_accepts_valid_numbers()
    {
        $this->assertTrue(PhoneNumberHelper::isValid('+22212345678'));
        $this->assertTrue(PhoneNumberHelper::isValid('123456'));
        $this->assertTrue(PhoneNumberHelper::isValid('12 34 56 78'));
    }

    /**
     * Les lettres, le « + » isolé et les longueurs hors bornes sont refusés.
     */
    public function test_it_rejects_invalid_numbers()
    {
        $this->assertFalse(PhoneNumberHelper::isValid('+'));
        $this->assertFalse(PhoneNumberHelper::isValid('abc123456'));
        $this->assertFalse(PhoneNumberHelper::isValid('12 34'));
        $this->assertFalse(PhoneNumberHelper::isValid('+2221234567890123456'));
    }
}
