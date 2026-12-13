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

    /** The SMTP talk against canned server replies: login, envelope, and a "." line that can't end the email early. */
    public function testSmtpSession(): void
    {
        [$client, $server] = stream_socket_pair(STREAM_PF_INET, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        fwrite($server, "220 hi\r\n250-smtp.test\r\n250 AUTH LOGIN\r\n334 VXNlcm5hbWU6\r\n334 UGFzc3dvcmQ6\r\n235 ok\r\n250 ok\r\n250 ok\r\n354 go\r\n250 queued\r\n");
        MailService::smtpSession($client, 'shop@gmail.test', 'app pass', 'juan@printmo.test', "Subject: x\r\n\r\nHi\r\n.\r\nBye");
        fclose($client);
        $sent = stream_get_contents($server);

        $this->assertStringContainsString("AUTH LOGIN\r\n" . base64_encode('shop@gmail.test') . "\r\n" . base64_encode('app pass') . "\r\n", $sent);
        $this->assertStringContainsString("MAIL FROM:<shop@gmail.test>\r\nRCPT TO:<juan@printmo.test>\r\nDATA\r\n", $sent);
        $this->assertStringEndsWith("Hi\r\n..\r\nBye\r\n.\r\nQUIT\r\n", $sent);
    }

    public function testSmtpSessionStopsOnARefusal(): void
    {
        [$client, $server] = stream_socket_pair(STREAM_PF_INET, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        fwrite($server, "220 hi\r\n250 ok\r\n334 a\r\n334 b\r\n535 5.7.8 Username and Password not accepted\r\n");
        $this->expectExceptionMessage('SMTP: wanted 235, got 535 5.7.8 Username and Password not accepted');
        MailService::smtpSession($client, 'shop@gmail.test', 'wrong', 'juan@printmo.test', 'x');
    }
}
