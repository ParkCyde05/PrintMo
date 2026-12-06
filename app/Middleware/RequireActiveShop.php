<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;

/**
 * Shop pages need a verified, active shop. A merchant whose shop is pending,
 * rejected or deactivated sees only the status page (design 5).
 */
final class RequireActiveShop implements Middleware
{
    public function handle(): void
    {
        $shop = Auth::shop();
        if ($shop === null || $shop['verification_status'] !== 'verified' || (int) $shop['is_active'] !== 1) {
            redirect('/shop/status');
        }
    }
}
