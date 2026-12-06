<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\UserError;
use App\Models\Payouts;
use App\Services\PayoutService;

/** Admin: merchant payout requests (M4-11). Marking paid is a record; the money moves outside the app. */
final class PayoutController extends Controller
{
    public function index(): void
    {
        $this->render('admin/payouts', ['title' => 'Payouts', 'payouts' => (new Payouts())->adminList()]);
    }

    public function paid(int $payoutId): void
    {
        try {
            (new PayoutService())->markPaid($payoutId, Auth::id());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/admin/payouts');
        }
        $this->redirect('/admin/payouts', 'success', 'Payout marked paid. The merchant was notified.');
    }
}
