<?php

declare(strict_types=1);

namespace App\Core;

/** Stops the request with an HTTP status and a message the user may see. */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    /** "Not found" and "not yours" give the same answer, so IDs can't be probed. */
    public static function notFound(): self
    {
        return new self(404, 'Page not found.');
    }

    public static function forbidden(): self
    {
        return new self(403, 'You do not have access to this page.');
    }
}
