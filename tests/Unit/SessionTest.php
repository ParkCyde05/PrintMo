<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Session;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    public function testNormalLoginExpiresAfterIdleLimit(): void
    {
        $now = 2_000_000_000;
        $this->assertFalse(Session::isExpired([], $now), 'a brand-new session has nothing to expire');
        $this->assertFalse(Session::isExpired(['_seen' => $now - Session::IDLE_SECONDS], $now));
        $this->assertTrue(Session::isExpired(['_seen' => $now - Session::IDLE_SECONDS - 1], $now));
    }

    public function testRememberedLoginLastsRememberDays(): void
    {
        $now = 2_000_000_000;
        $days = Session::REMEMBER_DAYS * 86400;
        $this->assertFalse(Session::isExpired(['_remember' => true, '_seen' => $now - Session::IDLE_SECONDS - 1], $now));
        $this->assertFalse(Session::isExpired(['_remember' => true, '_seen' => $now - $days], $now));
        $this->assertTrue(Session::isExpired(['_remember' => true, '_seen' => $now - $days - 1], $now));
    }
}
