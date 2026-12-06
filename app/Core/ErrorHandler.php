<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Turns every PHP warning into an exception and every exception into a
 * friendly page. Details go to storage/logs/app.log with a reference code;
 * users never see PHP errors unless app.debug is true.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        // Stack traces in the log never contain argument values (no passwords in logs).
        ini_set('zend.exception_ignore_args', '1');
        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $level)) {
                return false;
            }
            throw new \ErrorException($message, 0, $level, $file, $line);
        });
        set_exception_handler([self::class, 'handle']);
    }

    public static function handle(\Throwable $e): void
    {
        if ($e instanceof HttpException) {
            self::show($e->status, $e->getMessage(), null);
            return;
        }
        $reference = strtoupper(bin2hex(random_bytes(4)));
        self::log($reference, $e);
        self::show(500, 'Something went wrong on our side. Reference: ' . $reference, self::$debug ? (string) $e : null);
    }

    public static function log(string $reference, \Throwable $e): void
    {
        $entry = sprintf(
            "[%s] %s %s: %s in %s:%d\n%s\n",
            date('Y-m-d H:i:s'),
            $reference,
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        error_log($entry, 3, BASE_PATH . '/storage/logs/app.log');
    }

    private static function show(int $status, string $message, ?string $details): void
    {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $message . "\n" . ($details ?? '') . "\n");
            exit(1);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $message]);
            return;
        }
        try {
            View::render('errors/error', ['title' => 'Error ' . $status, 'status' => $status, 'message' => $message, 'details' => $details]);
        } catch (\Throwable) {
            echo '<h1>Error ' . $status . '</h1><p>' . e($message) . '</p>';
        }
    }
}
