<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** shop_ratings: a customer's 1-5 star rating of a shop, one per customer and shop. */
final class ShopRatings extends Model
{
    /** The customer's stars for the shop, or null if not rated yet. */
    public function starsBy(int $customerId, int $shopId): ?int
    {
        $stars = $this->value('SELECT stars FROM shop_ratings WHERE customer_user_id = ? AND shop_id = ?', [$customerId, $shopId]);
        return $stars === null ? null : (int) $stars;
    }

    /** Saves the rating; rating the same shop again replaces the old stars. */
    public function rate(int $customerId, int $shopId, int $stars): void
    {
        $this->run(
            'INSERT INTO shop_ratings (customer_user_id, shop_id, stars) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE stars = VALUES(stars)',
            [$customerId, $shopId, $stars]
        );
    }
}
