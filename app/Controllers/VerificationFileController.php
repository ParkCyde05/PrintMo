<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Models\VerificationFiles;
use App\Services\FileStorageService;

/** School ID and permit photos: only the owner and the admin may open them (design 5). */
final class VerificationFileController extends Controller
{
    public function show(int $fileId): void
    {
        $file = (new VerificationFiles())->find($fileId);
        if ($file === null || ((int) $file['owner_user_id'] !== Auth::id() && Auth::role() !== 'admin')) {
            throw HttpException::notFound();
        }
        (new FileStorageService())->send(FileStorageService::VERIFICATION, $file['stored_name'], $file['file_type'], $file['original_name']);
    }
}
