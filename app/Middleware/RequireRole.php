<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;

/** Allows only the listed roles. Always used after RequireLogin. */
final class RequireRole implements Middleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    public function handle(): void
    {
        if (!in_array(Auth::role(), $this->roles, true)) {
            throw HttpException::forbidden();
        }
    }
}
