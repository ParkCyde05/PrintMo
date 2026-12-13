<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Text messages through Semaphore (semaphore.co, a Philippine SMS gateway).
 * Off until config sms.api_key is set. One credit per message of up to 160 characters.
 */
final class SmsService
{
    public static function enabled(): bool
    {
        return (string) Config::get('sms.api_key', '') !== '';
    }

    /**
     * $phone as stored: +639XXXXXXXXX. True if Semaphore took the message.
     * Never throws: a failed text must not break the page. A message starting with "TEST" is dropped by Semaphore.
     */
    public static function send(string $phone, string $message): bool
    {
        if (!self::enabled()) {
            return false;
        }
        $fields = ['apikey' => (string) Config::get('sms.api_key'), 'number' => ltrim($phone, '+'), 'message' => $message];
        if ((string) Config::get('sms.sender', '') !== '') {
            $fields['sendername'] = (string) Config::get('sms.sender');   // must be a sender name approved on the Semaphore account
        }
        $reply = @file_get_contents('https://api.semaphore.co/api/v4/messages', false, stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($fields),
            'timeout' => 15,
            'ignore_errors' => true,   // read the error body too
        ]]));
        $rows = json_decode((string) $reply, true);
        // Success is a list with one row per message; an error is anything else.
        if (is_array($rows) && isset($rows[0]['message_id']) && ($rows[0]['status'] ?? '') !== 'Failed') {
            return true;
        }
        error_log('SMS to ' . $phone . ' failed: ' . substr((string) $reply, 0, 300));
        return false;
    }
}
