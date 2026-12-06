<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Shops;
use App\Models\Users;

/**
 * Who is logged in. The user row is read from the database on every
 * request, so a deactivated account is logged out at its next click.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;
    private static ?array $shop = null;
    private static bool $shopLoaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('user_id');
            if (is_int($id)) {
                $user = (new Users())->find($id);
                if ($user !== null && (int) $user['is_active'] === 1) {
                    self::$user = $user;
                } else {
                    Session::forget('user_id');
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        $user = self::user();
        if ($user === null) {
            throw new HttpException(401, 'Please log in first.');
        }
        return (int) $user['user_id'];
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['user_id']);
        self::$user = $user;
        self::$loaded = true;
        self::$shopLoaded = false;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$shop = null;
    }

    /** The shop of the logged-in merchant or shop staff member, or null. */
    public static function shop(): ?array
    {
        if (!self::$shopLoaded) {
            self::$shopLoaded = true;
            self::$shop = match (self::role()) {
                'merchant'   => (new Shops())->findByOwner(self::id()),
                'shop_staff' => (new Shops())->findForStaff(self::id()),
                default      => null,
            };
        }
        return self::$shop;
    }

    /** The shop id for shop pages. RequireActiveShop has already checked it. */
    public static function shopId(): int
    {
        $shop = self::shop();
        if ($shop === null) {
            throw HttpException::forbidden();
        }
        return (int) $shop['shop_id'];
    }
}
