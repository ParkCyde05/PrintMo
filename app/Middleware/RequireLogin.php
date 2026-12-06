<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;

final class RequireLogin implements Middleware
{
    public function handle(): void
    {
        if (!Auth::check()) {
            Session::message('warning', 'Please log in first.');
            redirect('/login');
        }
    }
}
