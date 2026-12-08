<?php
declare(strict_types=1);

namespace App;

final class Upload
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public static function validate(int $error, int $size, string $tmpPath): ?string
    {
        if ($error !== UPLOAD_ERR_OK) {
            return match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The image is too large.',
                UPLOAD_ERR_PARTIAL => 'The image was only partially uploaded.',
                default => "Upload failed (code {$error}).",
            };
        }
        if ($size > self::MAX_BYTES) {
            return 'The image must be 2 MB or smaller.';
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath) ?: '';
        if (!isset(self::TYPES[$mime]) || @getimagesize($tmpPath) === false) {
            return 'Only JPG, PNG, WebP or GIF images are allowed.';
        }
        return null;
    }

    public static function storeCover(?array $file, string $dir): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        $error = self::validate((int)$file['error'], (int)$file['size'], (string)$file['tmp_name']);
        if ($error !== null) {
            return [null, $error];
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return [null, 'Invalid upload.'];
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];   // generated name
        if (!move_uploaded_file($file['tmp_name'], rtrim($dir, '/') . '/' . $name)) {
            return [null, 'Could not save the image.'];
        }
        return [$name, null];
    }

    public static function delete(?string $name, string $dir): void
    {
        if ($name !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/', $name)) {
            @unlink(rtrim($dir, '/') . '/' . $name);
        }
    }
}
