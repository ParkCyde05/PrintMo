<?php

declare(strict_types=1);

namespace App\Middleware;

/** A check that runs before a controller. It redirects or throws to stop the request. */
interface Middleware
{
    public function handle(): void;
}
