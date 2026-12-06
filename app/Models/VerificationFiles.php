<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** verification_files: school ID photos and business permit photos. */
final class VerificationFiles extends Model
{
    public function find(int $fileId): ?array
    {
        return $this->one('SELECT * FROM verification_files WHERE file_id = ?', [$fileId]);
    }

    public function create(int $ownerId, string $purpose, array $stored): int
    {
        return $this->insert(
            'INSERT INTO verification_files (owner_user_id, purpose, original_name, stored_name, file_type, size_bytes)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$ownerId, $purpose, $stored['original_name'], $stored['stored_name'], $stored['file_type'], $stored['size_bytes']]
        );
    }
}
