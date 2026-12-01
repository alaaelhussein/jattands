<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;

/**
 * Traitement des images envoyées : type MIME réel, taille maximale, re-encodage GD
 * (supprime EXIF et GPS), nom de fichier aléatoire.
 */
final class ImageService
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Photo de profil carrée 512 px, enregistrée dans public/uploads/avatars. Retourne le nom du fichier. */
    public static function avatar(array $file): string
    {
        $image = self::load($file);
        $square = self::cropSquare($image, 512);
        $name = bin2hex(random_bytes(16)) . '.jpg';
        self::saveJpeg($square, PUBLIC_PATH . '/uploads/avatars/' . $name, 85);
        return $name;
    }

    /** Pièce d'identité ou selfie : stocké HORS racine web (storage/identity), 1600 px au plus. */
    public static function identityFile(array $file): string
    {
        $image = self::load($file);
        $resized = self::fit($image, 1600);
        $name = bin2hex(random_bytes(20)) . '.jpg';
        self::saveJpeg($resized, BASE_PATH . '/storage/identity/' . $name, 82);
        return $name;
    }

    public static function deleteAvatar(?string $name): void
    {
        if ($name !== null && $name !== '') {
            $path = PUBLIC_PATH . '/uploads/avatars/' . basename($name);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private static function load(array $file): \GdImage
    {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('Extension PHP GD manquante.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $message = in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Image trop lourde (5 Mo au maximum).'
                : 'Choisis une image.';
            throw new HttpException(422, $message, ['file' => $message]);
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new HttpException(422, 'Envoi invalide.');
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            throw new HttpException(422, 'Image trop lourde (5 Mo au maximum).', ['file' => 'Image trop lourde (5 Mo au maximum).']);
        }

        // Type réel lu dans le contenu, jamais l'extension ni le type annoncé par le navigateur.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, self::MIME_TYPES, true)) {
            throw new HttpException(422, 'Formats acceptés : JPEG, PNG ou WebP.', ['file' => 'Formats acceptés : JPEG, PNG ou WebP.']);
        }
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || $info[0] < 200 || $info[1] < 200 || $info[0] > 8000 || $info[1] > 8000) {
            throw new HttpException(422, 'Image illisible ou trop petite (200 px au minimum).', ['file' => 'Image illisible ou trop petite (200 px au minimum).']);
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png' => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        };
        if (!$image instanceof \GdImage) {
            throw new HttpException(422, 'Image illisible.', ['file' => 'Image illisible.']);
        }
        return $mime === 'image/jpeg' ? self::applyOrientation($image, $file['tmp_name']) : $image;
    }

    /** Redresse les photos de téléphone avant que l'EXIF ne disparaisse au re-encodage. */
    private static function applyOrientation(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        return $rotated instanceof \GdImage ? $rotated : $image;
    }

    private static function cropSquare(\GdImage $src, int $size): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
        return $dst;
    }

    private static function fit(\GdImage $src, int $max): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $ratio = min(1, $max / max($w, $h));
        $nw = (int) round($w * $ratio);
        $nh = (int) round($h * $ratio);
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private static function saveJpeg(\GdImage $image, string $path, int $quality): void
    {
        if (!imagejpeg($image, $path, $quality)) {
            throw new \RuntimeException("Écriture impossible : $path");
        }
    }
}
