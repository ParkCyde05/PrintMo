<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** documents: the customers' print files (Module 7). */
final class Documents extends Model
{
    private const ACTIVE_STATUSES = "'pending','confirmed','printing','ready_for_pickup'";

    public function create(int $ownerId, array $stored): int
    {
        return $this->insert(
            'INSERT INTO documents (owner_user_id, original_name, stored_name, file_type, size_bytes, page_count, page_count_verified)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$ownerId, $stored['original_name'], $stored['stored_name'], $stored['file_type'], $stored['size_bytes'], $stored['page_count'], (int) $stored['page_count_verified']]
        );
    }

    public function find(int $documentId): ?array
    {
        return $this->one('SELECT * FROM documents WHERE document_id = ?', [$documentId]);
    }

    /** A document of this customer only (IDOR check). */
    public function findOwned(int $documentId, int $ownerId): ?array
    {
        return $this->one('SELECT * FROM documents WHERE document_id = ? AND owner_user_id = ?', [$documentId, $ownerId]);
    }

    /** The customer's files, newest first, with where they are used. */
    public function forOwner(int $ownerId, ?int $limit = null): array
    {
        return $this->all(
            'SELECT d.*,
                    EXISTS (SELECT 1 FROM cart_items ci WHERE ci.document_id = d.document_id) AS in_cart,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.document_id = d.document_id) AS order_count
               FROM documents d
              WHERE d.owner_user_id = ?
              ORDER BY d.uploaded_at DESC, d.document_id DESC' . ($limit !== null ? ' LIMIT ' . $limit : ''),
            [$ownerId]
        );
    }

    /** Files the customer can still print (file not expired), for the item form. */
    public function printableForOwner(int $ownerId, bool $imagesOnly): array
    {
        return $this->all(
            'SELECT * FROM documents WHERE owner_user_id = ? AND file_deleted_at IS NULL'
            . ($imagesOnly ? " AND file_type IN ('jpg','png')" : '') . ' ORDER BY uploaded_at DESC, document_id DESC',
            [$ownerId]
        );
    }

    public function isInCart(int $documentId): bool
    {
        return $this->value('SELECT 1 FROM cart_items WHERE document_id = ? LIMIT 1', [$documentId]) !== null;
    }

    public function isInActiveOrder(int $documentId): bool
    {
        return $this->value(
            'SELECT 1 FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
              WHERE oi.document_id = ? AND o.status IN (' . self::ACTIVE_STATUSES . ') LIMIT 1',
            [$documentId]
        ) !== null;
    }

    public function isInAnyOrder(int $documentId): bool
    {
        return $this->value('SELECT 1 FROM order_items WHERE document_id = ? LIMIT 1', [$documentId]) !== null;
    }

    /** True if this shop has an order that prints this document (shop file access). */
    public function isInShopOrder(int $documentId, int $shopId): bool
    {
        return $this->value(
            'SELECT 1 FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
              WHERE oi.document_id = ? AND o.shop_id = ? LIMIT 1',
            [$documentId, $shopId]
        ) !== null;
    }

    /** The customer types the page count when detection failed. It stays unverified for the shop. */
    public function setTypedPages(int $documentId, int $ownerId, int $pages): int
    {
        return $this->affect(
            'UPDATE documents SET page_count = ? WHERE document_id = ? AND owner_user_id = ? AND page_count_verified = 0',
            [$pages, $documentId, $ownerId]
        );
    }

    /** Puts a new file in place of the old one: same document_id, so cart items keep it. */
    public function replaceFile(int $documentId, array $stored): void
    {
        $this->run(
            'UPDATE documents SET original_name = ?, stored_name = ?, file_type = ?, size_bytes = ?, page_count = ?, page_count_verified = ?,
                    uploaded_at = NOW(), file_deleted_at = NULL
              WHERE document_id = ?',
            [$stored['original_name'], $stored['stored_name'], $stored['file_type'], $stored['size_bytes'], $stored['page_count'], (int) $stored['page_count_verified'], $documentId]
        );
    }

    public function markFileDeleted(int $documentId): void
    {
        $this->run('UPDATE documents SET file_deleted_at = NOW() WHERE document_id = ? AND file_deleted_at IS NULL', [$documentId]);
    }

    public function delete(int $documentId): void
    {
        $this->run('DELETE FROM documents WHERE document_id = ?', [$documentId]);
    }

    // ----- expiry (scheduled_tasks.php) ----------------------------------------

    /**
     * Files whose orders all ended (completed, cancelled, unclaimed) at least
     * $days days ago. orders.updated_at is the time of the last change, so a
     * file is never deleted early (a later payment update only delays it).
     */
    public function expiredAfterOrders(int $days): array
    {
        return $this->all(
            "SELECT d.document_id, d.stored_name FROM documents d
              WHERE d.file_deleted_at IS NULL
                AND EXISTS (SELECT 1 FROM order_items oi WHERE oi.document_id = d.document_id)
                AND NOT EXISTS (SELECT 1 FROM cart_items ci WHERE ci.document_id = d.document_id)
                AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
                                 WHERE oi.document_id = d.document_id
                                   AND (o.status IN (" . self::ACTIVE_STATUSES . ') OR o.updated_at > NOW() - INTERVAL ? DAY))',
            [$days]
        );
    }

    /** Files never put in an order, uploaded at least $days days ago and not in a cart. */
    public function expiredUnattached(int $days): array
    {
        return $this->all(
            'SELECT d.document_id, d.stored_name FROM documents d
              WHERE d.file_deleted_at IS NULL
                AND d.uploaded_at < NOW() - INTERVAL ? DAY
                AND NOT EXISTS (SELECT 1 FROM order_items oi WHERE oi.document_id = d.document_id)
                AND NOT EXISTS (SELECT 1 FROM cart_items ci WHERE ci.document_id = d.document_id)',
            [$days]
        );
    }
}
