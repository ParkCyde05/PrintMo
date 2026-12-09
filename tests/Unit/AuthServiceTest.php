<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AuthService;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    public function testEachSignInButtonAcceptsOnlyItsRoles(): void
    {
        $this->assertTrue(AuthService::fitsButton('customer', 'customer'));
        $this->assertTrue(AuthService::fitsButton('merchant', 'merchant'));
        $this->assertTrue(AuthService::fitsButton('merchant', 'shop_staff'));
        $this->assertTrue(AuthService::fitsButton('admin', 'admin'));

        $this->assertFalse(AuthService::fitsButton('admin', 'customer'));
        $this->assertFalse(AuthService::fitsButton('customer', 'shop_staff'));
        $this->assertFalse(AuthService::fitsButton('merchant', 'admin'));
        $this->assertFalse(AuthService::fitsButton('owner', 'merchant'));
    }
}
