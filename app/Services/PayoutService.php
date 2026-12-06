<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Money;
use App\Core\UserError;
use App\Models\Payouts;
use App\Models\Reports;

/**
 * Payouts (M4-11): the merchant asks for part of the balance (report R5),
 * the admin marks it paid. A record only: no money moves in the app.
 */
final class PayoutService
{
    private Payouts $payouts;

    public function __construct()
    {
        $this->payouts = new Payouts();
    }

    /** $amount: checked "0.00" text from the form. The shop row lock stops two requests both using the same balance. */
    public function request(int $shopId, int $merchantId, string $amount): void
    {
        Database::transaction(function () use ($shopId, $merchantId, $amount): void {
            $this->payouts->lockShop($shopId);
            $balance = (new Reports())->balance($shopId);
            $available = $balance['available_balance'] ?? '0.00';
            if (Money::toCents($amount) > self::cents($available)) {
                throw new UserError('You can request at most ' . peso(Money::toDecimal(max(0, self::cents($available)))) . ' (your available balance).');
            }
            $this->payouts->create($shopId, $amount, $merchantId);
            (new NotificationService())->notifyAdmins('payout', 'Payout request: ' . $balance['shop_name'],
                $balance['shop_name'] . ' asked for a payout of ' . peso($amount) . '.');
        });
    }

    public function markPaid(int $payoutId, int $adminId): void
    {
        Database::transaction(function () use ($payoutId, $adminId): void {
            $payout = $this->payouts->find($payoutId) ?? throw new UserError('Payout not found.');
            if (!$this->payouts->markPaid($payoutId, $adminId)) {
                throw new UserError('This payout is already marked paid.');
            }
            (new NotificationService())->notify((int) $payout['owner_user_id'], 'payout', 'Payout paid',
                'Your payout of ' . peso($payout['amount']) . ' was marked paid by the admin.');
        });
    }

    /** DECIMAL text to centavos; the sign is kept in case a balance is ever below 0 (e.g. data fixed by hand). */
    private static function cents(string $amount): int
    {
        return str_starts_with($amount, '-') ? -Money::toCents(substr($amount, 1)) : Money::toCents($amount);
    }
}
