<?php

declare(strict_types=1);

namespace App\Core;

/**
 * PHP session with safe cookie settings (set here, because XAMPP's php.ini
 * has HttpOnly, SameSite and strict mode off) and one-request "flash" data:
 * messages, validation errors and old form input after a redirect.
 */
final class Session
{
    /** Flash data that arrived with this request (set by the request before). */
    private static array $flashed = [];

    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('EPSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => (Request::basePath() ?: '') . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => Request::isHttps(),
        ]);
        session_start();
        self::$flashed = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Keeps a value for the next request only (after a redirect). */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /** Adds a message (success, danger, warning, info) for the next page. */
    public static function message(string $type, string $text): void
    {
        $_SESSION['_flash']['messages'][] = [$type, $text];
    }

    /** Reads flash data that came with this request. */
    public static function flashed(string $key): mixed
    {
        return self::$flashed[$key] ?? null;
    }

    /** New session id at login, so a session id planted before login is useless. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Full logout: empties the data, expires the cookie, destroys the session file. */
    public static function destroy(): void
    {
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'],
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $params['secure'],
        ]);
        session_destroy();
    }
}
