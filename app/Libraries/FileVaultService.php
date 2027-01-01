<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

class FileVaultService
{
    private const ALLOWED_CATEGORIES = ['nota', 'bukti_so', 'bukti_lo', 'foto_meter', 'bukti_nontunai'];

    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    private const MAX_BYTES = 5242880; // 5 MB

    /**
     * Validate and store an uploaded receipt/document safely outside webroot (WRITEPATH/uploads/{category}).
     *
     * @return array{ok: bool, filename: ?string, error: ?string}
     */
    public function upload(?UploadedFile $file, string $category, string $prefix): array
    {
        if (! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Kategori penyimpanan tidak valid.'];
        }

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null, 'error' => null];
        }

        if (! $file->isValid()) {
            return ['ok' => false, 'filename' => null, 'error' => 'Gagal mengunggah berkas: ' . $file->getErrorString()];
        }

        if ($file->getSize() > self::MAX_BYTES) {
            return ['ok' => false, 'filename' => null, 'error' => 'Ukuran berkas melebihi batas maksimal 5 MB.'];
        }

        $ext  = strtolower((string) $file->getClientExtension());
        $mime = strtolower((string) $file->getMimeType());

        if (! in_array($ext, self::ALLOWED_EXT, true) || ! in_array($mime, self::ALLOWED_MIMES, true)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Format berkas ditolak. Hanya JPG, PNG, WEBP, atau PDF yang diizinkan.'];
        }

        $targetDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $category;
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safePrefix = preg_replace('/[^A-Za-z0-9_\-]/', '_', $prefix) ?: 'DOC';
        $filename   = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        $file->move($targetDir, $filename, true);

        return ['ok' => true, 'filename' => $filename, 'error' => null];
    }

    public function delete(string $category, ?string $filename): void
    {
        if (! $filename || ! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return;
        }

        $safeName = basename($filename);
        $path     = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $category . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function resolvePath(string $category, string $filename): ?string
    {
        if (! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return null;
        }

        $safeName = basename($filename);
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            return null;
        }

        // Primary: secure WRITEPATH vault
        $vaultPath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $category . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($vaultPath)) {
            return $vaultPath;
        }

        // Fallback: legacy native uploads folder (read-only compatibility for migrated records)
        $legacyPath = dirname(ROOTPATH) . DIRECTORY_SEPARATOR . 'native' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $category . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($legacyPath)) {
            return $legacyPath;
        }

        return null;
    }
}
