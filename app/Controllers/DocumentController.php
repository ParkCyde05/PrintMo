<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Session;
use App\Core\UserError;
use App\Models\Documents;
use App\Services\DocumentService;
use App\Services\FileStorageService;

/** Document upload, preview, page counts, deletion and secure download (Module 7). */
final class DocumentController extends Controller
{
    public function index(): void
    {
        $this->render('documents/index', [
            'title'     => 'My files',
            'documents' => (new Documents())->forOwner(Auth::id()),
            'maxFiles'  => (int) Config::get('uploads.max_files', 5),
            'maxMb'     => intdiv((int) Config::get('uploads.max_file_bytes', 20 * 1024 * 1024), 1024 * 1024),
        ]);
    }

    public function upload(): void
    {
        try {
            [$saved, $errors] = (new DocumentService())->upload(Request::files('files'), Auth::id());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/documents');
        }
        foreach ($errors as $error) {
            Session::message('danger', $error);
        }
        if ($saved !== []) {
            $unverified = array_filter($saved, fn (array $d): bool => !$d['page_count_verified']);
            Session::message('success', count($saved) . ' file(s) uploaded.');
            if ($unverified !== []) {
                Session::message('warning', 'We could not count the pages of ' . count($unverified) . ' file(s). Type the page count below; the shop will check it.');
            }
        }
        $this->redirect('/documents');
    }

    /** Preview page: images inline, PDF in the browser's viewer, DOCX details only. */
    public function show(int $documentId): void
    {
        $document = (new Documents())->findOwned($documentId, Auth::id()) ?? throw HttpException::notFound();
        $this->render('documents/show', [
            'title'      => $document['original_name'],
            'document'   => $document,
            'canReplace' => !(new Documents())->isInAnyOrder($documentId),
            'maxMb'      => intdiv((int) Config::get('uploads.max_file_bytes', 20 * 1024 * 1024), 1024 * 1024),
        ]);
    }

    public function pages(int $documentId): void
    {
        $pages = Request::int('page_count');
        try {
            (new DocumentService())->typePages($documentId, Auth::id(), $pages ?? 0);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/documents');
        }
        $this->redirect('/documents', 'success', 'Page count saved. The shop will confirm it.');
    }

    /** File replacement: one new file in place of this one. */
    public function replace(int $documentId): void
    {
        $back = '/documents/' . $documentId;
        try {
            $stored = (new DocumentService())->replace($documentId, Auth::id(), Request::files('file')[0] ?? throw new UserError('Choose the new file.'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), $back);
        }
        if (!$stored['page_count_verified']) {
            Session::message('warning', 'We could not count the pages of the new file. Type the page count on My files; the shop will check it.');
        }
        $this->redirect($back, 'success', 'File replaced. Cart items with this file now print all its pages.');
    }

    public function delete(int $documentId): void
    {
        try {
            (new DocumentService())->delete($documentId, Auth::id());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/documents');
        }
        $this->redirect('/documents', 'success', 'File deleted.');
    }

    /**
     * The file itself. Allowed: the customer who uploaded it, and the
     * merchant or staff of a shop that has it in an order. The admin: no (design 5).
     */
    public function file(int $documentId): void
    {
        $documents = new Documents();
        $document = $documents->find($documentId) ?? throw HttpException::notFound();
        $allowed = match (Auth::role()) {
            'customer'               => (int) $document['owner_user_id'] === Auth::id(),
            'merchant', 'shop_staff' => Auth::shop() !== null && $documents->isInShopOrder($documentId, Auth::shopId()),
            default                  => false,
        };
        if (!$allowed) {
            throw HttpException::notFound();
        }
        if ($document['file_deleted_at'] !== null) {
            throw new HttpException(410, 'This file has expired and was deleted. Ask the customer to upload it again.');
        }
        (new FileStorageService())->send(FileStorageService::DOCUMENTS, $document['stored_name'], $document['file_type'], $document['original_name'], Request::input('download') === '1');
    }
}
