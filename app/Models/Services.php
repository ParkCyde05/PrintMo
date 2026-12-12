<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** services and service_prices (Module 5). */
final class Services extends Model
{
    /** The merchant's services with their category and number of price options. */
    public function forShop(int $shopId): array
    {
        return $this->all(
            'SELECT s.service_id, s.service_name, s.description, s.is_available, c.category_name,
                    COUNT(sp.service_price_id) AS price_options
               FROM services s
               JOIN service_categories c ON c.category_id = s.category_id
               LEFT JOIN service_prices sp ON sp.service_id = s.service_id
              WHERE s.shop_id = ?
              GROUP BY s.service_id, s.service_name, s.description, s.is_available, c.category_name
              ORDER BY s.service_name',
            [$shopId]
        );
    }

    /** One service of one shop (the shop filter is the IDOR check). */
    public function findForShop(int $serviceId, int $shopId): ?array
    {
        return $this->one(
            'SELECT s.*, c.category_name, c.input_mode FROM services s
               JOIN service_categories c ON c.category_id = s.category_id
              WHERE s.service_id = ? AND s.shop_id = ?',
            [$serviceId, $shopId]
        );
    }

    public function find(int $serviceId): ?array
    {
        return $this->one(
            'SELECT s.*, c.category_name, c.input_mode FROM services s
               JOIN service_categories c ON c.category_id = s.category_id WHERE s.service_id = ?',
            [$serviceId]
        );
    }

    public function nameExists(int $shopId, string $name, int $exceptServiceId = 0): bool
    {
        return $this->value('SELECT 1 FROM services WHERE shop_id = ? AND service_name = ? AND service_id <> ?', [$shopId, $name, $exceptServiceId]) !== null;
    }

    public function create(int $shopId, int $categoryId, string $name, ?string $description): int
    {
        return $this->insert(
            'INSERT INTO services (shop_id, category_id, service_name, description) VALUES (?, ?, ?, ?)',
            [$shopId, $categoryId, $name, $description]
        );
    }

    public function update(int $serviceId, int $shopId, string $name, ?string $description, bool $available): void
    {
        $this->run(
            'UPDATE services SET service_name = ?, description = ?, is_available = ? WHERE service_id = ? AND shop_id = ?',
            [$name, $description, (int) $available, $serviceId, $shopId]
        );
    }

    /** All price options of a service (merchant view), with paper names and stock. */
    public function prices(int $serviceId): array
    {
        return $this->all(
            'SELECT sp.*, ps.size_name, pt.type_name, pt.is_paper, st.sheets_on_hand
               FROM service_prices sp
               JOIN services s ON s.service_id = sp.service_id
               JOIN paper_sizes ps ON ps.paper_size_id = sp.paper_size_id
               JOIN paper_types pt ON pt.paper_type_id = sp.paper_type_id
               LEFT JOIN shop_paper_stock st ON st.shop_id = s.shop_id
                     AND st.paper_size_id = sp.paper_size_id AND st.paper_type_id = sp.paper_type_id
              WHERE sp.service_id = ?
              ORDER BY ps.paper_size_id, pt.paper_type_id, sp.color_mode, sp.sides',
            [$serviceId]
        );
    }

    public function priceExists(int $serviceId, int $sizeId, int $typeId, string $color, string $sides): bool
    {
        return $this->value(
            'SELECT 1 FROM service_prices WHERE service_id = ? AND paper_size_id = ? AND paper_type_id = ? AND color_mode = ? AND sides = ?',
            [$serviceId, $sizeId, $typeId, $color, $sides]
        ) !== null;
    }

    public function addPrice(int $serviceId, int $sizeId, int $typeId, string $color, string $sides, string $price): void
    {
        $this->run(
            'INSERT INTO service_prices (service_id, paper_size_id, paper_type_id, color_mode, sides, price_per_page) VALUES (?, ?, ?, ?, ?, ?)',
            [$serviceId, $sizeId, $typeId, $color, $sides, $price]
        );
    }

    /** Updates a price option, only if it belongs to the merchant's shop. Returns rows matched. */
    public function updatePrice(int $priceId, int $shopId, string $price, bool $available): int
    {
        return $this->affect(
            'UPDATE service_prices sp JOIN services s ON s.service_id = sp.service_id
                SET sp.price_per_page = ?, sp.is_available = ?
              WHERE sp.service_price_id = ? AND s.shop_id = ?',
            [$price, (int) $available, $priceId, $shopId]
        );
    }

    // ----- what customers can order (v_orderable_options) ------------------

    /** Services a customer can order now at one shop, with the lowest price per page. */
    public function orderableForShop(int $shopId): array
    {
        return $this->all(
            'SELECT o.service_id, o.service_name, o.category_id, o.category_name, s.description,
                    MIN(o.price_per_page) AS from_price, COUNT(*) AS options
               FROM v_orderable_options o
               JOIN services s ON s.service_id = o.service_id
              WHERE o.shop_id = ?
              GROUP BY o.service_id, o.service_name, o.category_id, o.category_name, s.description
              ORDER BY o.category_id, o.service_name',
            [$shopId]
        );
    }

    /** The price options of one service that can be ordered now. */
    public function orderableOptions(int $serviceId): array
    {
        return $this->all('SELECT * FROM v_orderable_options WHERE service_id = ? ORDER BY paper_size_id, paper_type_id, color_mode, sides', [$serviceId]);
    }

    /** One orderable option, or null if it can't be ordered now. */
    public function orderableOption(int $servicePriceId): ?array
    {
        return $this->one('SELECT * FROM v_orderable_options WHERE service_price_id = ?', [$servicePriceId]);
    }

    /** Today's orderable option with the same service and spec as an old order item (quick reorder). */
    public function orderableMatch(int $serviceId, int $sizeId, int $typeId, string $colorMode, string $sides): ?array
    {
        return $this->one(
            'SELECT * FROM v_orderable_options WHERE service_id = ? AND paper_size_id = ? AND paper_type_id = ? AND color_mode = ? AND sides = ?',
            [$serviceId, $sizeId, $typeId, $colorMode, $sides]
        );
    }

    /** Shop ids that offer a category right now (for the category chips on the shop list). */
    public function shopIdsWithCategory(int $categoryId): array
    {
        return array_map('intval', array_column($this->all('SELECT DISTINCT shop_id FROM v_orderable_options WHERE category_id = ?', [$categoryId]), 'shop_id'));
    }
}
