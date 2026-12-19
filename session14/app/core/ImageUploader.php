<?php
declare(strict_types=1);

namespace App\Core;

use finfo;

/**
 * Validates and stores one uploaded product image.
 * Rules: JPEG/PNG/GIF only, checked by extension allowlist, real MIME type (finfo, not the browser's $_FILES['type'])
 * and getimagesize() (the file must decode as an image), max 2 MB, stored under a random name.
 * public/uploads/.htaccess additionally forbids running any script from the upload folder.
 */
final class ImageUploader
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    /** allowed extension => MIME type it must really have */
    private const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];

    public function __construct(private readonly string $directory)
    {
    }

    /**
     * @param array|null $file one entry of $_FILES
     * @return array{0: ?string, 1: ?string} [stored file name or null when nothing was uploaded, error message or null]
     */
    public function store(?array $file): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];   // the image is optional
        }
        if (!is_int($file['error']) || !is_string($file['tmp_name'] ?? null)) {
            return [null, 'Please upload a single image file.'];
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::MAX_BYTES) {
            return [null, 'The image must be 2 MB or smaller.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return [null, 'The upload failed. Please try again.'];
        }

        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$extension]) || self::TYPES[$extension] !== $mime) {
            return [null, 'Only JPEG, PNG or GIF images are allowed.'];
        }
        $info = @getimagesize($file['tmp_name']);   // @: a broken file is reported below, not as a PHP warning
        if ($info === false || $info['mime'] !== $mime || $info[0] < 1 || $info[1] < 1) {
            return [null, 'The file is not a valid image.'];
        }

        // Never trust the client's file name: store under a random one.
        $name = bin2hex(random_bytes(16)) . '.' . ($extension === 'jpeg' ? 'jpg' : $extension);
        if (!move_uploaded_file($file['tmp_name'], $this->directory . '/' . $name)) {
            error_log('Could not move upload into ' . $this->directory);
            return [null, 'The image could not be saved. Please try again.'];
        }
        return [$name, null];
    }

    /** Deletes a previously stored image (only plain file names created by store() are accepted). */
    public function delete(?string $name): void
    {
        if ($name !== null && preg_match('/^[0-9a-f]{32}\.(jpg|png|gif)$/', $name) && is_file($this->directory . '/' . $name)) {
            unlink($this->directory . '/' . $name);
        }
    }
}
