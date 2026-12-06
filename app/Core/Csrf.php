<?php

declare(strict_types=1);

namespace App\Core;

/**
 * One random token per session. Every POST form sends it in a hidden field
 * (csrf_field()); fetch() requests send it in the X-CSRF-Token header.
 */
final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf', $token);
        }
        return $token;
    }

    public static function check(): void
    {
        $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            throw new HttpException(403, 'Your session expired or the form is too old. Reload the page and try again.');
        }
    }
}
