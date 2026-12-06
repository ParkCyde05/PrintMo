<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** merchant_payouts (M4-11): payout requests. Record keeping only: no money moves. */
final class Payouts extends Model
{
    /** Locks the shop row, so two payout requests of one shop run one after the other. */
    public function lockShop(int $shopId): void
    {
        $this->run('SELECT shop_id FROM shops WHERE shop_id = ? FOR UPDATE', [$shopId]);
    }

    public function create(int $shopId, string $amount, int $userId): int
    {
        return $this->insert('INSERT INTO merchant_payouts (shop_id, amount, requested_by_user_id) VALUES (?, ?, ?)', [$shopId, $amount, $userId]);
    }

    public function forShop(int $shopId): array
    {
        return $this->all('SELECT * FROM merchant_payouts WHERE shop_id = ? ORDER BY requested_at DESC, payout_id DESC LIMIT 50', [$shopId]);
    }

    /** Admin list: requests waiting first, oldest first; then the paid ones, newest first. */
    public function adminList(): array
    {
        return $this->all(
            "SELECT p.*, sh.shop_name, sh.owner_user_id, u.first_name, u.last_name, u.email
               FROM merchant_payouts p
               JOIN shops sh ON sh.shop_id = p.shop_id
               JOIN users u  ON u.user_id = p.requested_by_user_id
              ORDER BY p.status = 'paid', IF(p.status = 'paid', NULL, p.requested_at), p.paid_at DESC, p.payout_id
              LIMIT 200"
        );
    }

    public function find(int $payoutId): ?array
    {
        return $this->one('SELECT p.*, sh.shop_name, sh.owner_user_id FROM merchant_payouts p JOIN shops sh ON sh.shop_id = p.shop_id WHERE p.payout_id = ?', [$payoutId]);
    }

    /** requested -> paid, only once (a second click changes nothing and returns false). */
    public function markPaid(int $payoutId, int $adminId): bool
    {
        return $this->affect(
            "UPDATE merchant_payouts SET status = 'paid', paid_by_user_id = ?, paid_at = NOW() WHERE payout_id = ? AND status = 'requested'",
            [$adminId, $payoutId]
        ) === 1;
    }
}
