<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Carts;
use App\Models\Notifications;

/**
 * Renders app/Views/<name>.php inside a layout. Views get only the data
 * passed in; they contain no SQL and escape every value with e().
 */
final class View
{
    public static function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $data['content'] = self::capture($view, $data);
        $data['nav'] = self::navData();
        echo self::capture('layouts/' . $layout, $data);
    }

    /** Badge numbers for the navbar: unread notifications and cart items. */
    private static function navData(): array
    {
        if (!Auth::check()) {
            return ['unread' => 0, 'cart' => 0];
        }
        return [
            'unread' => (new Notifications())->unreadCount(Auth::id()),
            'cart'   => Auth::role() === 'customer' ? (new Carts())->itemCount(Auth::id()) : 0,
        ];
    }

    /** Renders one view file to a string (also used for partials). */
    public static function capture(string $view, array $data = []): string
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        $render = static function (string $__file, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__file;
        };
        ob_start();
        try {
            $render($file, $data);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
