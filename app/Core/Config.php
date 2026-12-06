<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Reads app/Config/config.php once. Values are read with dot keys,
 * e.g. Config::get('db.host').
 */
final class Config
{
    private static array $items = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            http_response_code(500);
            exit("Setup is not finished: copy app/Config/config.example.php to app/Config/config.php.\n");
        }
        self::$items = require $file;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
