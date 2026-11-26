<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\ValidationException;

/**
 * Validated image uploads (logo, stamp, signatures).
 *  - size limit, real MIME detection (finfo), extension whitelist, getimagesize()
 *  - images are re-encoded with GD, which strips any embedded payloads / metadata
 *  - stored outside the web root under storage/uploads with random names
 */
final class UploadService
{
    private const ALLOWED = ['image/png' => 'png', 'image/jpeg' => 'jpg'];

    public static function storeImage(?array $file, string $folder, int $maxWidth = 1200): string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new ValidationException('Upload failed. Please choose a PNG or JPG image.');
        }
        $max = (int) App::config('app.upload_max_bytes', 2 * 1024 * 1024);
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $max) {
            throw new ValidationException('Image must be smaller than ' . round($max / 1048576, 1) . ' MB.');
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp) && !(App::isTesting() && is_file($tmp))) {
            throw new ValidationException('Invalid upload.');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            throw new ValidationException('Only PNG and JPG images are allowed.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::ALLOWED[$mime]) || @getimagesize($tmp) === false) {
            throw new ValidationException('The file is not a valid PNG/JPG image.');
        }
        $img = $mime === 'image/png' ? @imagecreatefrompng($tmp) : @imagecreatefromjpeg($tmp);
        if (!$img) {
            throw new ValidationException('The image could not be processed.');
        }
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w > $maxWidth) {
            $nh = (int) round($h * $maxWidth / $w);
            $resized = imagecreatetruecolor($maxWidth, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }
        $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
        $dir = storage_path('uploads/' . $folder);
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $rel = 'uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.png';
        imagesavealpha($img, true);
        imagepng($img, storage_path($rel), 6);
        imagedestroy($img);
        return $rel;
    }

    public static function delete(?string $rel): void
    {
        if (!$rel) {
            return;
        }
        $path = realpath(storage_path($rel));
        $root = realpath(storage_path('uploads'));
        if ($path && $root && str_starts_with($path, $root) && is_file($path)) {
            @unlink($path);
        }
    }
}
