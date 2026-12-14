<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** shops, shop_operating_hours and shop_staff (Module 4). */
final class Shops extends Model
{
    /** Adds r.rating (average stars, 1 decimal) and r.rating_count; both NULL for a shop nobody rated. */
    private const RATING_JOIN = '
        LEFT JOIN (SELECT shop_id, ROUND(AVG(stars), 1) AS rating, COUNT(*) AS rating_count FROM shop_ratings GROUP BY shop_id) r
               ON r.shop_id = sh.shop_id';

    public function find(int $shopId): ?array
    {
        return $this->one('SELECT * FROM shops WHERE shop_id = ?', [$shopId]);
    }

    public function findByOwner(int $userId): ?array
    {
        return $this->one('SELECT * FROM shops WHERE owner_user_id = ?', [$userId]);
    }

    public function findForStaff(int $userId): ?array
    {
        return $this->one('SELECT sh.* FROM shops sh JOIN shop_staff ss ON ss.shop_id = sh.shop_id WHERE ss.user_id = ?', [$userId]);
    }

    public function nameExists(string $name, int $exceptShopId = 0): bool
    {
        return $this->value('SELECT 1 FROM shops WHERE shop_name = ? AND shop_id <> ?', [$name, $exceptShopId]) !== null;
    }

    /** The owner and every active staff member: who gets shop notifications. */
    public function memberIds(int $shopId): array
    {
        $rows = $this->all(
            'SELECT sh.owner_user_id AS user_id FROM shops sh JOIN users u ON u.user_id = sh.owner_user_id
              WHERE sh.shop_id = ? AND u.is_active = 1
             UNION
             SELECT ss.user_id FROM shop_staff ss JOIN users u ON u.user_id = ss.user_id
              WHERE ss.shop_id = ? AND u.is_active = 1',
            [$shopId, $shopId]
        );
        return array_map('intval', array_column($rows, 'user_id'));
    }

    /**
     * Shops a customer can order from: verified, active, owner active.
     * Temporarily closed shops are listed with a "closed" badge.
     */
    public function listForCustomers(string $search = ''): array
    {
        $sql = 'SELECT sh.shop_id, sh.shop_name, sh.description, sh.address_line, sh.barangay, sh.city,
                       sh.is_temporarily_closed, sh.student_discount_pct, sh.faculty_staff_discount_pct, r.rating, r.rating_count
                  FROM shops sh
                  JOIN users u ON u.user_id = sh.owner_user_id' . self::RATING_JOIN . '
                 WHERE sh.verification_status = \'verified\' AND sh.is_active = 1 AND u.is_active = 1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (sh.shop_name LIKE ? OR sh.city LIKE ? OR sh.barangay LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params = [$like, $like, $like];
        }
        return $this->all($sql . ' ORDER BY sh.is_temporarily_closed, sh.shop_name', $params);
    }

    /** One shop for the customer shop page, only if customers may see it. */
    public function findVisible(int $shopId): ?array
    {
        return $this->one(
            'SELECT sh.*, r.rating, r.rating_count FROM shops sh JOIN users u ON u.user_id = sh.owner_user_id' . self::RATING_JOIN . '
              WHERE sh.shop_id = ? AND sh.verification_status = \'verified\' AND sh.is_active = 1 AND u.is_active = 1',
            [$shopId]
        );
    }

    public function create(array $shop): int
    {
        return $this->insert(
            'INSERT INTO shops (owner_user_id, shop_name, description, contact_number, permit_number, permit_file_id,
                                address_line, barangay, city, landmark, maps_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $shop['owner_user_id'], $shop['shop_name'], $shop['description'], $shop['contact_number'],
                $shop['permit_number'], $shop['permit_file_id'], $shop['address_line'], $shop['barangay'],
                $shop['city'], $shop['landmark'], $shop['maps_url'],
            ]
        );
    }

    /** Merchant's shop details form (M4-03, M4-04, M4-05, discounts, time settings). */
    public function updateDetails(int $shopId, array $d): void
    {
        $this->run(
            'UPDATE shops SET shop_name = ?, description = ?, contact_number = ?, address_line = ?, barangay = ?, city = ?,
                              landmark = ?, maps_url = ?, is_temporarily_closed = ?, student_discount_pct = ?,
                              faculty_staff_discount_pct = ?, gcash_fee_pct = ?, prep_minutes = ?, minutes_per_100_pages = ?
              WHERE shop_id = ?',
            [
                $d['shop_name'], $d['description'], $d['contact_number'], $d['address_line'], $d['barangay'], $d['city'],
                $d['landmark'], $d['maps_url'], $d['is_temporarily_closed'], $d['student_discount_pct'],
                $d['faculty_staff_discount_pct'], $d['gcash_fee_pct'], $d['prep_minutes'], $d['minutes_per_100_pages'], $shopId,
            ]
        );
    }

    /** A rejected shop sends a new permit: back to pending for the admin. */
    public function resubmit(int $shopId, string $permitNumber, int $permitFileId): void
    {
        $this->run(
            "UPDATE shops SET permit_number = ?, permit_file_id = ?, verification_status = 'pending',
                              reviewed_by_user_id = NULL, reviewed_at = NULL, rejection_reason = NULL
              WHERE shop_id = ? AND verification_status = 'rejected'",
            [$permitNumber, $permitFileId, $shopId]
        );
    }

    /** Weekday => [opens_at, closes_at] (HH:MM:SS). Missing weekday = closed. */
    public function hours(int $shopId): array
    {
        $hours = [];
        foreach ($this->all('SELECT weekday, opens_at, closes_at FROM shop_operating_hours WHERE shop_id = ? ORDER BY weekday', [$shopId]) as $row) {
            $hours[(int) $row['weekday']] = [$row['opens_at'], $row['closes_at']];
        }
        return $hours;
    }

    /** Replaces the whole week. Called inside a transaction. */
    public function replaceHours(int $shopId, array $hours): void
    {
        $this->run('DELETE FROM shop_operating_hours WHERE shop_id = ?', [$shopId]);
        foreach ($hours as $weekday => [$opens, $closes]) {
            $this->run('INSERT INTO shop_operating_hours (shop_id, weekday, opens_at, closes_at) VALUES (?, ?, ?, ?)', [$shopId, $weekday, $opens, $closes]);
        }
    }

    // ----- admin -----------------------------------------------------------

    /** Admin list: pending first, then the rest, with owner details. */
    public function adminList(string $status): array
    {
        $sql = 'SELECT sh.*, u.first_name, u.last_name, u.email, u.is_active AS owner_active
                  FROM shops sh JOIN users u ON u.user_id = sh.owner_user_id';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE sh.verification_status = ?';
            $params[] = $status;
        }
        return $this->all($sql . " ORDER BY sh.verification_status = 'pending' DESC, sh.created_at", $params);
    }

    /** verified or rejected; only a pending shop can be reviewed. Returns rows changed. */
    public function review(int $shopId, string $status, int $adminId, ?string $reason): int
    {
        return $this->affect(
            "UPDATE shops SET verification_status = ?, reviewed_by_user_id = ?, reviewed_at = NOW(), rejection_reason = ?
              WHERE shop_id = ? AND verification_status = 'pending'",
            [$status, $adminId, $reason, $shopId]
        );
    }

    public function setActive(int $shopId, bool $active): void
    {
        $this->run('UPDATE shops SET is_active = ? WHERE shop_id = ?', [(int) $active, $shopId]);
    }

    // ----- staff (M4-08) ---------------------------------------------------

    public function staff(int $shopId): array
    {
        return $this->all(
            'SELECT u.user_id, u.email, u.first_name, u.last_name, u.phone, u.is_active, ss.created_at
               FROM shop_staff ss JOIN users u ON u.user_id = ss.user_id
              WHERE ss.shop_id = ? ORDER BY u.first_name, u.last_name',
            [$shopId]
        );
    }

    public function addStaff(int $userId, int $shopId, int $createdBy): void
    {
        $this->run('INSERT INTO shop_staff (user_id, shop_id, created_by_user_id) VALUES (?, ?, ?)', [$userId, $shopId, $createdBy]);
    }

    public function isStaffOf(int $userId, int $shopId): bool
    {
        return $this->value('SELECT 1 FROM shop_staff WHERE user_id = ? AND shop_id = ?', [$userId, $shopId]) !== null;
    }
}
