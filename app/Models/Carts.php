<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** carts, cart_items and cart_item_finishings (Module 8). One cart per customer and shop. */
final class Carts extends Model
{
    /** A cart with what pricing and the estimate need from its shop. */
    private const CART = 'SELECT c.cart_id, c.customer_user_id, c.shop_id, sh.shop_name, sh.student_discount_pct, sh.faculty_staff_discount_pct, sh.gcash_fee_pct,
                                 sh.prep_minutes, sh.minutes_per_100_pages
                            FROM carts c JOIN shops sh ON sh.shop_id = c.shop_id
                           WHERE c.customer_user_id = ?';

    public function itemCount(int $customerId): int
    {
        return (int) $this->value(
            'SELECT COUNT(*) FROM cart_items ci JOIN carts c ON c.cart_id = ci.cart_id WHERE c.customer_user_id = ?',
            [$customerId]
        );
    }

    /** All the customer's carts, one per shop, oldest first. */
    public function allForCustomer(int $customerId): array
    {
        return $this->all(self::CART . ' ORDER BY c.cart_id', [$customerId]);
    }

    /** The customer's cart at one shop. $lock: FOR UPDATE (checkout, edits). */
    public function forShop(int $customerId, int $shopId, bool $lock = false): ?array
    {
        return $this->one(self::CART . ' AND c.shop_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$customerId, $shopId]);
    }

    /** Creates the customer's cart at this shop if there is none and returns it locked. */
    public function open(int $customerId, int $shopId): array
    {
        $this->run('INSERT INTO carts (customer_user_id, shop_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE cart_id = cart_id', [$customerId, $shopId]);
        return $this->forShop($customerId, $shopId, true);
    }

    /**
     * The items with everything needed to show and price them. orderable = the
     * option is in v_orderable_options right now; sheets_on_hand is the shop's stock.
     */
    public function items(int $cartId): array
    {
        return $this->all(
            'SELECT ci.*, sp.service_id, sp.paper_size_id, sp.paper_type_id, sp.color_mode, sp.sides, sp.price_per_page,
                    s.service_name, cat.input_mode, ps.size_name, pt.type_name, pt.is_paper,
                    d.original_name, d.file_type, d.page_count, d.page_count_verified, d.file_deleted_at,
                    COALESCE(st.sheets_on_hand, 0) AS sheets_on_hand,
                    (o.service_price_id IS NOT NULL) AS orderable
               FROM cart_items ci
               JOIN carts c               ON c.cart_id = ci.cart_id
               JOIN service_prices sp     ON sp.service_price_id = ci.service_price_id
               JOIN services s            ON s.service_id = sp.service_id
               JOIN service_categories cat ON cat.category_id = s.category_id
               JOIN paper_sizes ps        ON ps.paper_size_id = sp.paper_size_id
               JOIN paper_types pt        ON pt.paper_type_id = sp.paper_type_id
               LEFT JOIN documents d      ON d.document_id = ci.document_id
               LEFT JOIN shop_paper_stock st ON st.shop_id = c.shop_id AND st.paper_size_id = sp.paper_size_id AND st.paper_type_id = sp.paper_type_id
               LEFT JOIN v_orderable_options o ON o.service_price_id = ci.service_price_id
              WHERE ci.cart_id = ?
              ORDER BY ci.cart_item_id',
            [$cartId]
        );
    }

    /** The finishing options chosen for the items of a cart: [cart_item_id => [option rows]]. */
    public function finishings(int $cartId): array
    {
        $byItem = [];
        foreach ($this->all(
            'SELECT cif.cart_item_id, f.finishing_option_id, f.option_name, f.price_unit, f.unit_price, f.extra_minutes, f.is_available
               FROM cart_item_finishings cif
               JOIN cart_items ci        ON ci.cart_item_id = cif.cart_item_id
               JOIN finishing_options f  ON f.finishing_option_id = cif.finishing_option_id
              WHERE ci.cart_id = ?
              ORDER BY f.finishing_option_id',
            [$cartId]
        ) as $row) {
            $byItem[(int) $row['cart_item_id']][] = $row;
        }
        return $byItem;
    }

    /** One item of this customer's cart (IDOR check), with its service and input mode. */
    public function findItem(int $itemId, int $customerId): ?array
    {
        return $this->one(
            'SELECT ci.*, c.shop_id, sp.service_id, sp.paper_size_id, sp.paper_type_id, cat.input_mode FROM cart_items ci
               JOIN carts c ON c.cart_id = ci.cart_id
               JOIN service_prices sp ON sp.service_price_id = ci.service_price_id
               JOIN services s ON s.service_id = sp.service_id
               JOIN service_categories cat ON cat.category_id = s.category_id
              WHERE ci.cart_item_id = ? AND c.customer_user_id = ?',
            [$itemId, $customerId]
        );
    }

    public function addItem(int $cartId, array $item): int
    {
        return $this->insert(
            'INSERT INTO cart_items (cart_id, service_price_id, document_id, page_selection, typed_pages, copies) VALUES (?, ?, ?, ?, ?, ?)',
            [$cartId, $item['service_price_id'], $item['document_id'], $item['page_selection'], $item['typed_pages'], $item['copies']]
        );
    }

    public function updateItem(int $itemId, array $item): void
    {
        $this->run(
            'UPDATE cart_items SET service_price_id = ?, document_id = ?, page_selection = ?, typed_pages = ?, copies = ? WHERE cart_item_id = ?',
            [$item['service_price_id'], $item['document_id'], $item['page_selection'], $item['typed_pages'], $item['copies'], $itemId]
        );
    }

    /** After a file is replaced its pages may differ, so cart items using it print all pages again. */
    public function resetPagesForDocument(int $documentId): void
    {
        $this->run('UPDATE cart_items SET page_selection = NULL WHERE document_id = ?', [$documentId]);
    }

    public function setFinishings(int $itemId, array $optionIds): void
    {
        $this->run('DELETE FROM cart_item_finishings WHERE cart_item_id = ?', [$itemId]);
        foreach ($optionIds as $optionId) {
            $this->run('INSERT INTO cart_item_finishings (cart_item_id, finishing_option_id) VALUES (?, ?)', [$itemId, $optionId]);
        }
    }

    /** Removes an item; the cart row goes too when it was the last one (a cart exists only while it has items). */
    public function deleteItem(int $itemId, int $cartId): void
    {
        $this->run('DELETE FROM cart_items WHERE cart_item_id = ?', [$itemId]);
        $this->run('DELETE FROM carts WHERE cart_id = ? AND NOT EXISTS (SELECT 1 FROM cart_items WHERE cart_id = ?)', [$cartId, $cartId]);
    }

    /** Empties the cart: items and their finishing go with it (ON DELETE CASCADE). */
    public function delete(int $cartId): void
    {
        $this->run('DELETE FROM carts WHERE cart_id = ?', [$cartId]);
    }
}
