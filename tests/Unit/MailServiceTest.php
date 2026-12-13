<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\MailService;
use PHPUnit\Framework\TestCase;

/** The .eml text: headers can't be injected, the subject survives non-ASCII, lines end in CRLF. */
final class MailServiceTest extends TestCase
{
    public function testMessage(): void
    {
        $eml = MailService::message("juan@printmo.test\r\nBcc: x@evil.test", 'PrintMo <no-reply@printmo.test>',
            "Order ₱50 ready\nBcc: y@evil.test", "Hi Juan,\n\nReady.", 'Mon, 14 Dec 2026 10:00:00 +0800');
        [$head, $body] = explode("\r\n\r\n", $eml, 2);

        $this->assertStringNotContainsString("\nBcc:", $head);                 // no header line was added
        $this->assertStringStartsWith('To: juan@printmo.test Bcc: x@evil.test', $head);
        $this->assertMatchesRegularExpression('/^Subject: .*=\?UTF-8\?B\?/m', $head);
        $this->assertSame("Order ₱50 ready Bcc: y@evil.test", mb_decode_mimeheader(substr(explode("\r\n", $head)[2], 9)));
        $this->assertSame("Hi Juan,\r\n\r\nReady.", $body);
    }
}
