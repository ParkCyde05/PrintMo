<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** customer_profiles: school details and ID verification of customers. */
final class CustomerProfiles extends Model
{
    public function find(int $userId): ?array
    {
        return $this->one('SELECT * FROM customer_profiles WHERE user_id = ?', [$userId]);
    }

    public function schoolIdTaken(string $number, int $exceptUserId = 0): bool
    {
        return $this->value('SELECT 1 FROM customer_profiles WHERE school_id_number = ? AND user_id <> ?', [$number, $exceptUserId]) !== null;
    }

    public function create(int $userId, string $type, string $schoolIdNumber, int $photoFileId): void
    {
        $this->run(
            'INSERT INTO customer_profiles (user_id, customer_type, school_id_number, id_photo_file_id) VALUES (?, ?, ?, ?)',
            [$userId, $type, $schoolIdNumber, $photoFileId]
        );
    }

    /** New school details or photo: the account waits for the admin again. */
    public function resubmit(int $userId, string $type, string $schoolIdNumber, int $photoFileId): void
    {
        $this->run(
            "UPDATE customer_profiles
                SET customer_type = ?, school_id_number = ?, id_photo_file_id = ?, verification_status = 'unverified',
                    reviewed_by_user_id = NULL, reviewed_at = NULL, rejection_reason = NULL
              WHERE user_id = ?",
            [$type, $schoolIdNumber, $photoFileId, $userId]
        );
    }

    /** Admin decision on an unverified profile. Returns rows changed (0 = already reviewed). */
    public function review(int $userId, string $status, int $adminId, ?string $reason): int
    {
        return $this->affect(
            "UPDATE customer_profiles SET verification_status = ?, reviewed_by_user_id = ?, reviewed_at = NOW(), rejection_reason = ?
              WHERE user_id = ? AND verification_status = 'unverified'",
            [$status, $adminId, $reason, $userId]
        );
    }

    /** Admin list with account details, oldest waiting first. */
    public function adminList(string $status): array
    {
        $sql = 'SELECT cp.*, u.email, u.first_name, u.last_name, u.phone, u.is_active, u.created_at AS registered_at
                  FROM customer_profiles cp JOIN users u ON u.user_id = cp.user_id';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE cp.verification_status = ?';
            $params[] = $status;
        }
        return $this->all($sql . ' ORDER BY cp.updated_at', $params);
    }
}
