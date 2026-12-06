<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;
use App\Models\CustomerProfiles;
use App\Models\Users;
use App\Models\VerificationFiles;

/**
 * Customer accounts (Module 1): sign-up with a school ID photo, school ID
 * re-submission, the admin's verification and account (de)activation.
 */
final class AccountService
{
    private FileStorageService $files;
    private AuthService $auth;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->files = new FileStorageService();
        $this->auth = new AuthService();
        $this->notifications = new NotificationService();
    }

    /**
     * Creates user + ID photo + customer profile in one transaction. The
     * photo is saved first; if the database part fails, the photo is removed.
     * $data: first_name, last_name, email, phone|null, customer_type, school_id_number, password.
     */
    public function registerCustomer(array $data, array $photoUpload): int
    {
        $stored = $this->files->saveImage($photoUpload);
        try {
            return Database::transaction(function () use ($data, $stored): int {
                $users = new Users();
                if ($users->emailExists($data['email'])) {
                    throw new UserError('An account with this email already exists.');
                }
                if ((new CustomerProfiles())->schoolIdTaken($data['school_id_number'])) {
                    throw new UserError('This school ID number is already registered.');
                }
                $userId = $users->create($data['email'], password_hash($data['password'], PASSWORD_DEFAULT), 'customer', $data['first_name'], $data['last_name'], $data['phone']);
                $fileId = (new VerificationFiles())->create($userId, 'school_id', $stored);
                (new CustomerProfiles())->create($userId, $data['customer_type'], $data['school_id_number'], $fileId);
                $this->auth->log($userId, 'registered', label($data['customer_type']));
                $this->auth->log($userId, 'id_uploaded', null);
                return $userId;
            });
        } catch (\Throwable $e) {
            $this->files->delete(FileStorageService::VERIFICATION, $stored['stored_name']);
            throw $this->friendlyDuplicate($e);
        }
    }

    public function updateProfile(int $userId, string $firstName, string $lastName, ?string $phone): void
    {
        (new Users())->updateProfile($userId, $firstName, $lastName, $phone);
        $this->auth->log($userId, 'profile_updated', null);
    }

    /** New customer type, school ID number or photo: back to "unverified" for the admin. */
    public function resubmitSchoolId(int $userId, string $type, string $schoolIdNumber, array $photoUpload): void
    {
        $stored = $this->files->saveImage($photoUpload);
        try {
            Database::transaction(function () use ($userId, $type, $schoolIdNumber, $stored): void {
                $profiles = new CustomerProfiles();
                if ($profiles->schoolIdTaken($schoolIdNumber, $userId)) {
                    throw new UserError('This school ID number is already registered.');
                }
                $fileId = (new VerificationFiles())->create($userId, 'school_id', $stored);
                $profiles->resubmit($userId, $type, $schoolIdNumber, $fileId);
                $this->auth->log($userId, 'id_uploaded', label($type) . ', ' . $schoolIdNumber);
            });
        } catch (\Throwable $e) {
            $this->files->delete(FileStorageService::VERIFICATION, $stored['stored_name']);
            throw $this->friendlyDuplicate($e);
        }
    }

    /** Admin: verify or reject a waiting customer (M1-05, M1-09). */
    public function reviewCustomer(int $customerId, bool $approve, int $adminId, ?string $reason): void
    {
        Database::transaction(function () use ($customerId, $approve, $adminId, $reason): void {
            $changed = (new CustomerProfiles())->review($customerId, $approve ? 'verified' : 'rejected', $adminId, $approve ? null : $reason);
            if ($changed === 0) {
                throw new UserError('This customer was already reviewed.');
            }
            $this->auth->log($customerId, $approve ? 'id_verified' : 'id_rejected', $reason);
            if ($approve) {
                $this->notifications->notify($customerId, 'account', 'School ID verified', 'Your account is verified. You can now place orders.');
            } else {
                $this->notifications->notify($customerId, 'account', 'School ID not accepted', 'Reason: ' . $reason . ' Upload a new photo on your profile page.');
            }
        });
    }

    /** Admin: (de)activate any account except their own (M1-07). */
    public function setActive(int $userId, bool $active, int $adminId): void
    {
        if ($userId === $adminId) {
            throw new UserError('You cannot deactivate your own account.');
        }
        Database::transaction(function () use ($userId, $active): void {
            (new Users())->setActive($userId, $active);
            $this->auth->log($userId, $active ? 'account_activated' : 'account_deactivated', 'By the admin');
            if ($active) {
                $this->notifications->notify($userId, 'account', 'Account activated', 'Your account is active again.');
            }
        });
    }

    /** A UNIQUE-key error from a race (two sign-ups at once) becomes a normal message. */
    private function friendlyDuplicate(\Throwable $e): \Throwable
    {
        if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
            return new UserError('This email or ID number is already registered.');
        }
        return $e;
    }
}
