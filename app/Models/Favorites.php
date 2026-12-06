<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** favorites: a customer's favorite services (M2-05). */
final class Favorites extends Model
{
    /** @return list<int> */
    public function serviceIds(int $customerId): array
    {
        return array_map('intval', array_column($this->all('SELECT service_id FROM favorites WHERE customer_user_id = ?', [$customerId]), 'service_id'));
    }

    /** Adds or removes a favorite. Returns true if it is a favorite now. */
    public function toggle(int $customerId, int $serviceId): bool
    {
        if ($this->affect('DELETE FROM favorites WHERE customer_user_id = ? AND service_id = ?', [$customerId, $serviceId]) > 0) {
            return false;
        }
        $this->run('INSERT INTO favorites (customer_user_id, service_id) VALUES (?, ?)', [$customerId, $serviceId]);
        return true;
    }

    /** Favorite services with their shop, and whether they can be ordered now. */
    public function forCustomer(int $customerId): array
    {
        return $this->all(
            'SELECT s.service_id, s.service_name, c.category_name, sh.shop_id, sh.shop_name, f.created_at,
                    EXISTS (SELECT 1 FROM v_orderable_options o WHERE o.service_id = s.service_id) AS orderable,
                    (SELECT MIN(o.price_per_page) FROM v_orderable_options o WHERE o.service_id = s.service_id) AS from_price
               FROM favorites f
               JOIN services s ON s.service_id = f.service_id
               JOIN service_categories c ON c.category_id = s.category_id
               JOIN shops sh ON sh.shop_id = s.shop_id
              WHERE f.customer_user_id = ?
              ORDER BY f.created_at DESC',
            [$customerId]
        );
    }
}
