<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Shops;
use App\Services\ShopService;

/** Admin: merchant verification (M4-06) and shop activation (M4-07). */
final class ShopController extends Controller
{
    private const STATUSES = ['pending', 'verified', 'rejected'];

    public function index(): void
    {
        $status = Request::input('status', 'pending');
        $status = in_array($status, self::STATUSES, true) ? $status : '';
        $this->render('admin/shops', [
            'title'    => 'Shop verification',
            'status'   => $status,
            'statuses' => self::STATUSES,
            'shops'    => (new Shops())->adminList($status),
        ]);
    }

    public function verify(int $shopId): void
    {
        $this->review($shopId, true, null);
    }

    public function reject(int $shopId): void
    {
        $reason = Request::input('reason');
        if ($reason === '' || mb_strlen($reason) > 255) {
            $this->back([], 'Write a reason (at most 255 characters) so the merchant knows what to fix.', '/admin/shops');
        }
        $this->review($shopId, false, $reason);
    }

    public function toggle(int $shopId): void
    {
        $shop = (new Shops())->find($shopId) ?? throw HttpException::notFound();
        $activate = (int) $shop['is_active'] !== 1;
        (new ShopService())->setActive($shopId, $activate);
        $this->redirect(Request::backPath('/admin/shops'), 'success', ($activate ? 'Activated ' : 'Deactivated ') . $shop['shop_name'] . '.');
    }

    private function review(int $shopId, bool $approve, ?string $reason): void
    {
        try {
            (new ShopService())->review($shopId, $approve, Auth::id(), $reason);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/admin/shops');
        }
        $this->redirect('/admin/shops', 'success', $approve ? 'Shop verified.' : 'Shop rejected. The merchant was notified.');
    }
}
