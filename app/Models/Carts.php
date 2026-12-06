<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** carts, cart_items and cart_item_finishings (Module 8). */
final class Carts extends Model
{
    public function itemCount(int $customerId): int
    {
        return (int) $this->value(
            'SELECT COUNT(*) FROM cart_items ci JOIN carts c ON c.cart_id = ci.cart_id WHERE c.customer_user_id = ?',
            [$customerId]
        );
    }
}
