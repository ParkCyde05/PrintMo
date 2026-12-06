<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Core\Validator;
use App\Models\Payouts;
use App\Models\Reports;
use App\Services\PayoutService;

/** Merchant money (M4-11): transactions, earnings per month (R4), balance (R5), payout requests. */
final class EarningsController extends Controller
{
    public function index(): void
    {
        $shopId = Auth::shopId();
        $reports = new Reports();
        $this->render('shop/earnings', [
            'title'   => 'Earnings',
            'months'  => $reports->earningsByMonth($shopId),
            'balance' => $reports->balance($shopId),
            'payouts' => (new Payouts())->forShop($shopId),
        ]);
    }

    public function transactions(): void
    {
        $this->render('shop/transactions', [
            'title'        => 'Transactions',
            'transactions' => (new Reports())->shopTransactions(Auth::shopId()),
        ]);
    }

    public function requestPayout(): void
    {
        $v = (new Validator(Request::all()))->money('amount', 'Amount');
        if ($v->fails()) {
            $this->back($v->errors(), null, '/shop/earnings');
        }
        try {
            (new PayoutService())->request(Auth::shopId(), Auth::id(), $v->value('amount'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/earnings');
        }
        $this->redirect('/shop/earnings', 'success', 'Payout requested. The admin will mark it paid.');
    }
}
