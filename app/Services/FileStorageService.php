<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\HttpException;
use App\Core\UserError;
use Smalot\PdfParser\Parser;

/**
 * Saves uploads outside public/ with random names, detects page counts and
 * sends files back to people who may see them (design section 8).
 * Uploaded files are only ever read with readfile(): never included or run.
 */
final class FileStorageService
{
    public const DOCUMENTS = 'documents';
    public const VERIFICATION = 'verification';
    public const PAYMENTS = 'payments';

    private const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** Detected MIME type => our file type. */
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    private const DOCUMENT_TYPES = ['application/pdf' => 'pdf', self::DOCX_MIME => 'docx', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** The file name extensions allowed for each file type. */
    private const EXTENSIONS = ['jpg' => ['jpg', 'jpeg'], 'png' => ['png'], 'pdf' => ['pdf'], 'docx' => ['docx']];

    public const MIME_OF = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf', 'docx' => self::DOCX_MIME];

    /** A school ID or permit photo: JPG or PNG only. */
    public function saveImage(array $upload): array
    {
        return $this->save($upload, self::VERIFICATION, self::IMAGE_TYPES);
    }

    /** A GCash receipt screenshot from the customer: JPG or PNG only. */
    public function saveProof(array $upload): array
    {
        return $this->save($upload, self::PAYMENTS, self::IMAGE_TYPES);
    }

    /** A print document: PDF, DOCX, JPG or PNG, with its page count. */
    public function saveDocument(array $upload): array
    {
        $stored = $this->save($upload, self::DOCUMENTS, self::DOCUMENT_TYPES);
        [$stored['page_count'], $stored['page_count_verified']] = $this->detectPages($stored['path'], $stored['file_type']);
        return $stored;
    }

    /**
     * Checks one upload and moves it into storage. Returns original_name,
     * stored_name, file_type, size_bytes and the full path.
     * Order: upload error -> size -> real MIME type -> extension -> random name -> move.
     */
    private function save(array $upload, string $folder, array $allowedTypes): array
    {
        $name = $this->cleanName((string) $upload['name']);
        $maxBytes = (int) Config::get('uploads.max_file_bytes', 20 * 1024 * 1024);
        $error = (int) $upload['error'];
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int) $upload['size'] > $maxBytes) {
            throw new UserError($name . ': the file is larger than ' . intdiv($maxBytes, 1024 * 1024) . ' MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $upload['tmp_name'])) {
            throw new UserError($name . ': the upload failed. Please try again.');
        }
        if ((int) $upload['size'] === 0) {
            throw new UserError($name . ': the file is empty.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']) ?: '';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $type = $allowedTypes[$mime] ?? null;
        // Some PHP builds report a Word file as a plain ZIP: accept it only if it really is a Word document.
        if ($type === null && isset($allowedTypes[self::DOCX_MIME]) && $extension === 'docx'
            && in_array($mime, ['application/zip', 'application/octet-stream'], true) && $this->isWordFile($upload['tmp_name'])) {
            $type = 'docx';
        }
        $allowedNames = implode(', ', array_unique(array_map('strtoupper', array_values($allowedTypes))));
        if ($type === null) {
            throw new UserError($name . ': this file type is not allowed. Allowed: ' . $allowedNames . '.');
        }
        if (!in_array($extension, self::EXTENSIONS[$type], true)) {
            throw new UserError($name . ': the file name ends in .' . $extension . ' but the file is a ' . strtoupper($type) . '.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $type;
        $path = $this->path($folder, $storedName);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0770, true);
        }
        if (!move_uploaded_file($upload['tmp_name'], $path)) {
            throw new \RuntimeException('Could not move the uploaded file into storage.');
        }
        return [
            'original_name' => $name,
            'stored_name'   => $storedName,
            'file_type'     => $type,
            'size_bytes'    => (int) $upload['size'],
            'path'          => $path,
        ];
    }

    /**
     * [page count, verified?]. Images are 1 page. PDF: smalot/pdfparser.
     * DOCX: the <Pages> value Word saves in docProps/app.xml. If detection
     * fails, the count is 1 and unverified: the customer types the real count
     * and the shop must confirm it before the order is confirmed (Q13).
     */
    public function detectPages(string $path, string $type): array
    {
        try {
            $pages = match ($type) {
                'jpg', 'png' => 1,
                'pdf'        => count((new Parser())->parseFile($path)->getPages()),
                'docx'       => $this->docxPages($path),
                default      => 0,
            };
        } catch (\Throwable) {
            $pages = 0;   // locked or damaged file
        }
        return $pages > 0 && $pages <= 65535 ? [$pages, true] : [1, false];
    }

    public function path(string $folder, string $storedName): string
    {
        $base = rtrim((string) Config::get('uploads.dir', BASE_PATH . '/storage/uploads'), '/\\');
        return $base . '/' . $folder . '/' . basename($storedName);
    }

    /** Deletes a stored file if it is there. Returns true if a file was removed. */
    public function delete(string $folder, string $storedName): bool
    {
        $path = $this->path($folder, $storedName);
        return is_file($path) && unlink($path);
    }

    /** Sends a stored file. PDF and images open in the browser; DOCX downloads. */
    public function send(string $folder, string $storedName, string $type, string $originalName, bool $forceDownload = false): never
    {
        $path = $this->path($folder, $storedName);
        if (!is_file($path)) {
            throw new HttpException(404, 'The file is missing. It may have expired and been deleted.');
        }
        $inline = !$forceDownload && $type !== 'docx';
        $asciiName = preg_replace('/[^A-Za-z0-9._ -]/', '_', $originalName) ?: 'file';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . self::MIME_OF[$type]);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode($originalName));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');   // replaces the site-wide DENY: our own pages show PDFs in an iframe
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    private function docxPages(string $path): int
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return 0;
        }
        $xml = $zip->getFromName('docProps/app.xml');
        $zip->close();
        return is_string($xml) && preg_match('#<Pages>(\d+)</Pages>#', $xml, $m) ? (int) $m[1] : 0;
    }

    private function isWordFile(string $path): bool
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return false;
        }
        $isWord = $zip->locateName('word/document.xml') !== false;
        $zip->close();
        return $isWord;
    }

    /** The name from the user's device, safe to store and show: no folders, no control characters. */
    private function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? 'file';
        return mb_substr($name === '' ? 'file' : $name, 0, 255);
    }
}
