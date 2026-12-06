<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;
use App\Models\Shops;
use App\Models\Users;
use App\Models\VerificationFiles;

/**
 * Printing shops (Module 4): merchant sign-up with a business permit, the
 * admin's review, shop (de)activation, opening hours and staff accounts.
 */
final class ShopService
{
    private Shops $shops;
    private FileStorageService $files;
    private AuthService $auth;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->shops = new Shops();
        $this->files = new FileStorageService();
        $this->auth = new AuthService();
        $this->notifications = new NotificationService();
    }

    /**
     * Merchant account + permit photo + shop (pending) in one transaction.
     * $owner: first_name, last_name, email, phone, password. $shop: the shop form fields.
     */
    public function register(array $owner, array $shop, array $permitUpload): int
    {
        $stored = $this->files->saveImage($permitUpload);
        try {
            return Database::transaction(function () use ($owner, $shop, $stored): int {
                $users = new Users();
                if ($users->emailExists($owner['email'])) {
                    throw new UserError('An account with this email already exists.');
                }
                if ($this->shops->nameExists($shop['shop_name'])) {
                    throw new UserError('A shop with this name already exists.');
                }
                $userId = $users->create($owner['email'], password_hash($owner['password'], PASSWORD_DEFAULT), 'merchant', $owner['first_name'], $owner['last_name'], $owner['phone']);
                $shop['owner_user_id'] = $userId;
                $shop['permit_file_id'] = (new VerificationFiles())->create($userId, 'business_permit', $stored);
                $shopId = $this->shops->create($shop);
                $this->auth->log($userId, 'registered', 'Merchant of ' . $shop['shop_name']);
                $this->notifications->notifyAdmins('shop', 'New shop to review', $shop['shop_name'] . ' registered and waits for verification.');
                return $shopId;
            });
        } catch (\Throwable $e) {
            $this->files->delete(FileStorageService::VERIFICATION, $stored['stored_name']);
            if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
                throw new UserError('This email or shop name is already registered.');
            }
            throw $e;
        }
    }

    /** A rejected shop sends a new permit number and photo. */
    public function resubmitPermit(int $shopId, int $ownerId, string $permitNumber, array $permitUpload): void
    {
        $stored = $this->files->saveImage($permitUpload);
        try {
            Database::transaction(function () use ($shopId, $ownerId, $permitNumber, $stored): void {
                $fileId = (new VerificationFiles())->create($ownerId, 'business_permit', $stored);
                $this->shops->resubmit($shopId, $permitNumber, $fileId);
                $this->notifications->notifyAdmins('shop', 'Shop sent a new permit', 'Shop #' . $shopId . ' sent a new permit for review.');
            });
        } catch (\Throwable $e) {
            $this->files->delete(FileStorageService::VERIFICATION, $stored['stored_name']);
            throw $e;
        }
    }

    /** Admin: verify or reject a pending shop (M4-06). */
    public function review(int $shopId, bool $approve, int $adminId, ?string $reason): void
    {
        Database::transaction(function () use ($shopId, $approve, $adminId, $reason): void {
            $shop = $this->shops->find($shopId);
            if ($shop === null || $this->shops->review($shopId, $approve ? 'verified' : 'rejected', $adminId, $approve ? null : $reason) === 0) {
                throw new UserError('This shop was already reviewed.');
            }
            if ($approve) {
                $this->notifications->notify((int) $shop['owner_user_id'], 'shop', 'Shop verified', $shop['shop_name'] . ' is verified. Add your services, prices and paper stock so customers can order.');
            } else {
                $this->notifications->notify((int) $shop['owner_user_id'], 'shop', 'Shop not verified', 'Reason: ' . $reason . ' You can send a new permit on your shop status page.');
            }
        });
    }

    /** Admin: (de)activate a shop (M4-07). A deactivated shop disappears for customers. */
    public function setActive(int $shopId, bool $active): void
    {
        $shop = $this->shops->find($shopId) ?? throw new UserError('Shop not found.');
        Database::transaction(function () use ($shop, $shopId, $active): void {
            $this->shops->setActive($shopId, $active);
            $this->notifications->notifyShop($shopId, 'shop', $active ? 'Shop activated' : 'Shop deactivated', $active
                ? $shop['shop_name'] . ' is active again and visible to customers.'
                : $shop['shop_name'] . ' was deactivated by the admin and is hidden from customers. Contact the admin.');
        });
    }

    /** Opening hours (M4-05). $hours: weekday 1-7 => [opens 'HH:MM', closes 'HH:MM']; missing day = closed. */
    public function saveHours(int $shopId, array $hours): void
    {
        foreach ($hours as [$opens, $closes]) {
            if ($closes <= $opens) {
                throw new UserError('Closing time must be after opening time.');
            }
        }
        Database::transaction(fn () => $this->shops->replaceHours($shopId, $hours));
    }

    /** Merchant creates a shop staff login (M4-08). */
    public function addStaff(int $shopId, int $merchantId, array $staff): void
    {
        Database::transaction(function () use ($shopId, $merchantId, $staff): void {
            $users = new Users();
            if ($users->emailExists($staff['email'])) {
                throw new UserError('An account with this email already exists.');
            }
            $userId = $users->create($staff['email'], password_hash($staff['password'], PASSWORD_DEFAULT), 'shop_staff', $staff['first_name'], $staff['last_name'], $staff['phone']);
            $this->shops->addStaff($userId, $shopId, $merchantId);
            $this->auth->log($userId, 'registered', 'Shop staff, added by the shop owner');
        });
    }

    /** Merchant switches a staff login on or off. Only staff of their own shop. */
    public function toggleStaff(int $shopId, int $staffUserId): bool
    {
        if (!$this->shops->isStaffOf($staffUserId, $shopId)) {
            throw new UserError('This person is not on your staff list.');
        }
        $user = (new Users())->find($staffUserId);
        $activate = (int) $user['is_active'] !== 1;
        Database::transaction(function () use ($staffUserId, $activate): void {
            (new Users())->setActive($staffUserId, $activate);
            $this->auth->log($staffUserId, $activate ? 'account_activated' : 'account_deactivated', 'By the shop owner');
        });
        return $activate;
    }
}
