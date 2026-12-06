<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Models\CustomerProfiles;
use App\Services\AccountService;

/** Admin: school ID verification of customers (M1-05, M1-09). */
final class CustomerController extends Controller
{
    private const STATUSES = ['unverified', 'verified', 'rejected'];

    public function index(): void
    {
        $status = Request::input('status', 'unverified');
        $status = in_array($status, self::STATUSES, true) ? $status : '';
        $this->render('admin/customers', [
            'title'     => 'Customer verification',
            'status'    => $status,
            'statuses'  => self::STATUSES,
            'customers' => (new CustomerProfiles())->adminList($status),
        ]);
    }

    public function verify(int $userId): void
    {
        $this->review($userId, true, null);
    }

    public function reject(int $userId): void
    {
        $reason = Request::input('reason');
        if ($reason === '' || mb_strlen($reason) > 255) {
            $this->back([], 'Write a reason (at most 255 characters) so the customer knows what to fix.', '/admin/customers');
        }
        $this->review($userId, false, $reason);
    }

    private function review(int $userId, bool $approve, ?string $reason): void
    {
        try {
            (new AccountService())->reviewCustomer($userId, $approve, Auth::id(), $reason);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/admin/customers');
        }
        $this->redirect('/admin/customers', 'success', $approve ? 'Customer verified.' : 'Customer rejected. They were notified.');
    }
}
