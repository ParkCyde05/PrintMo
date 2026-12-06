<?php

declare(strict_types=1);

namespace App\Core;

/** Read-only helpers around $_SERVER, $_POST, $_GET and $_FILES. */
final class Request
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** The app folder in the URL: "/eprinting" under Apache, "" on PHP's built-in server. */
    public static function basePath(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        return rtrim($dir, '/');
    }

    /** The route path, e.g. "/orders/5", without the base path and query string. */
    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        return $path;
    }

    /** A trimmed text field from POST (or GET for query strings). Arrays give ''. */
    public static function input(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    /** A whole number from the request, or null if it is missing or not a number. */
    public static function int(string $key): ?int
    {
        $value = self::input($key);
        return preg_match('/^\d{1,9}$/', $value) ? (int) $value : null;
    }

    /** A list of whole numbers, e.g. finishing[]=1&finishing[]=3. Anything else is dropped. */
    public static function intList(string $key): array
    {
        $values = $_POST[$key] ?? [];
        if (!is_array($values)) {
            return [];
        }
        $ints = [];
        foreach ($values as $value) {
            if (is_string($value) && preg_match('/^\d{1,9}$/', $value)) {
                $ints[] = (int) $value;
            }
        }
        return array_values(array_unique($ints));
    }

    /** All POST fields as strings (for validation). */
    public static function all(): array
    {
        return array_map(fn ($v) => is_string($v) ? trim($v) : $v, $_POST);
    }

    /**
     * Uploaded files of one input as a simple list, for single (name="file")
     * and multiple (name="files[]") inputs. Empty slots are dropped.
     */
    public static function files(string $key): array
    {
        $raw = $_FILES[$key] ?? null;
        if (!is_array($raw) || !isset($raw['error'])) {
            return [];
        }
        if (!is_array($raw['error'])) {
            return $raw['error'] === UPLOAD_ERR_NO_FILE ? [] : [$raw];
        }
        $files = [];
        foreach (array_keys($raw['error']) as $i) {
            if ($raw['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name'     => $raw['name'][$i],
                'type'     => $raw['type'][$i],
                'tmp_name' => $raw['tmp_name'][$i],
                'error'    => $raw['error'][$i],
                'size'     => $raw['size'][$i],
            ];
        }
        return $files;
    }

    public static function isHttps(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
    }

    public static function ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return is_string($ip) ? substr($ip, 0, 45) : null;
    }

    /**
     * True when the body is bigger than post_max_size. PHP then empties
     * $_POST and $_FILES, so this is checked before the CSRF token (Q7).
     */
    public static function postTooLarge(): bool
    {
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        return $length > self::iniBytes((string) ini_get('post_max_size'));
    }

    /** The page the user came from (same site only), for "go back" redirects. */
    public static function backPath(string $fallback = '/'): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $parts = parse_url($referer);
        if (!is_array($parts) || ($parts['host'] ?? '') !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
            return $fallback;
        }
        $path = $parts['path'] ?? '/';
        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return ($path === '' ? '/' : $path) . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }

    /** Converts php.ini sizes such as "110M" to bytes. */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;
        return match (strtoupper(substr($value, -1))) {
            'G' => $number * 1024 ** 3,
            'M' => $number * 1024 ** 2,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
