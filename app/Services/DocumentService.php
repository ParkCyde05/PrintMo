<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\UserError;
use App\Models\Carts;
use App\Models\Documents;

/** Customer print documents (Module 7): upload, typed page counts, deletion rules. */
final class DocumentService
{
    public const MAX_TYPED_PAGES = 2000;

    private Documents $documents;
    private FileStorageService $files;

    public function __construct()
    {
        $this->documents = new Documents();
        $this->files = new FileStorageService();
    }

    /**
     * Saves 1 to 5 files. Each file is checked on its own: good files are
     * kept even if another one fails. Returns [saved rows, error messages].
     */
    public function upload(array $uploads, int $ownerId): array
    {
        $max = (int) Config::get('uploads.max_files', 5);
        if ($uploads === []) {
            throw new UserError('Choose at least one file.');
        }
        if (count($uploads) > $max) {
            throw new UserError('You can upload at most ' . $max . ' files at a time.');
        }
        $saved = [];
        $errors = [];
        foreach ($uploads as $upload) {
            try {
                $saved[] = $this->saveOne($upload, $ownerId);
            } catch (UserError $e) {
                $errors[] = $e->getMessage();
            }
        }
        return [$saved, $errors];
    }

    /** One file: store it, then insert its row; if the row fails, the file is removed again. */
    public function saveOne(array $upload, int $ownerId): array
    {
        $stored = $this->files->saveDocument($upload);
        try {
            $stored['document_id'] = $this->documents->create($ownerId, $stored);
        } catch (\Throwable $e) {
            $this->files->delete(FileStorageService::DOCUMENTS, $stored['stored_name']);
            throw $e;
        }
        return $stored;
    }

    /** The customer types the page count of a file whose pages could not be counted. */
    public function typePages(int $documentId, int $ownerId, int $pages): void
    {
        $document = $this->documents->findOwned($documentId, $ownerId) ?? throw new UserError('File not found.');
        if ((int) $document['page_count_verified'] === 1) {
            throw new UserError('The page count of this file was counted automatically and can\'t be changed.');
        }
        if ($this->documents->isInAnyOrder($documentId)) {
            throw new UserError('This file is already in an order. The shop confirms its page count.');
        }
        if ($pages < 1 || $pages > self::MAX_TYPED_PAGES) {
            throw new UserError('Enter a page count from 1 to ' . self::MAX_TYPED_PAGES . '.');
        }
        $this->documents->setTypedPages($documentId, $ownerId, $pages);
    }

    /**
     * File expiry (design 1, run by scripts/scheduled_tasks.php). Files of
     * finished orders: the file goes, the row stays (old orders show its name).
     * Files never ordered: row and file go. Returns [after orders, unattached].
     */
    public function expire(int $afterOrderDays, int $unattachedDays): array
    {
        $afterOrders = 0;
        foreach ($this->documents->expiredAfterOrders($afterOrderDays) as $d) {
            $this->documents->markFileDeleted((int) $d['document_id']);   // row first: never a row pointing at a missing file
            $this->files->delete(FileStorageService::DOCUMENTS, $d['stored_name']);
            $afterOrders++;
        }
        $unattached = 0;
        foreach ($this->documents->expiredUnattached($unattachedDays) as $d) {
            try {
                $this->documents->delete((int) $d['document_id']);
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? null) !== 1451) {
                    throw $e;
                }
                continue;   // 1451: put in a cart or order since the query ran, so keep it
            }
            $this->files->delete(FileStorageService::DOCUMENTS, $d['stored_name']);
            $unattached++;
        }
        return [$afterOrders, $unattached];
    }

    /**
     * Deletion rules: not while in the cart or in an active order. A file of
     * finished orders keeps its row (old orders still show its name) but the
     * file itself is removed. A file never ordered is removed completely.
     */
    /**
     * File replacement: a new file takes the place of the old one (same id). Not for a file in
     * an order: the shop keeps what was ordered. In the cart, an image stays an image and a
     * document stays a document, so every cart item can still print it.
     */
    public function replace(int $documentId, int $ownerId, array $upload): array
    {
        $old = $this->documents->findOwned($documentId, $ownerId) ?? throw new UserError('File not found.');
        if ($this->documents->isInAnyOrder($documentId)) {
            throw new UserError('This file is in an order, so it stays as the shop received it. Upload the new file as a new file.');
        }
        $stored = $this->files->saveDocument($upload);
        $isImage = static fn (string $type): bool => in_array($type, ['jpg', 'png'], true);
        try {
            if ($this->documents->isInCart($documentId) && $isImage($old['file_type']) !== $isImage($stored['file_type'])) {
                throw new UserError('This file is in your cart, so replace ' . ($isImage($old['file_type']) ? 'a photo with a photo (JPG or PNG).' : 'a document with a document (PDF or DOCX).'));
            }
            Database::transaction(function () use ($documentId, $stored): void {
                $this->documents->replaceFile($documentId, $stored);
                (new Carts())->resetPagesForDocument($documentId);
            });
        } catch (\Throwable $e) {
            $this->files->delete(FileStorageService::DOCUMENTS, $stored['stored_name']);
            throw $e;
        }
        if ($old['file_deleted_at'] === null) {
            $this->files->delete(FileStorageService::DOCUMENTS, $old['stored_name']);
        }
        return $stored;
    }

    public function delete(int $documentId, int $ownerId): void
    {
        $document = $this->documents->findOwned($documentId, $ownerId) ?? throw new UserError('File not found.');
        if ($this->documents->isInCart($documentId)) {
            throw new UserError('This file is in your cart. Remove the cart item first.');
        }
        if ($this->documents->isInActiveOrder($documentId)) {
            throw new UserError('This file is part of an order that is not finished yet.');
        }
        $this->files->delete(FileStorageService::DOCUMENTS, $document['stored_name']);
        if ($this->documents->isInAnyOrder($documentId)) {
            $this->documents->markFileDeleted($documentId);
        } else {
            $this->documents->delete($documentId);
        }
    }
}
