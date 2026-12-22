<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Subida segura de archivos: se valida el tipo real (finfo), se descarta el nombre
 * original y se guarda con nombre aleatorio y extensión derivada del tipo.
 */
final class Upload
{
    public const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    public static function hasFile(?array $file): bool
    {
        return is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** Convierte $_FILES['campo[]'] en una lista de archivos individuales (ignora los vacíos). */
    public static function normalize(?array $files): array
    {
        if (!$files || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return self::hasFile($files) ? [$files] : [];
        }
        $out = [];
        foreach (array_keys($files['name']) as $i) {
            $f = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
            if (self::hasFile($f)) {
                $out[] = $f;
            }
        }
        return $out;
    }

    /** Foto única (servicios, perfiles, carrusel). Devuelve la ruta relativa a /public. */
    public static function image(array $file, string $subdir): string
    {
        return self::save($file, $subdir, self::IMAGES, MAX_IMAGE_BYTES)['path'];
    }

    /** Foto o video de una reseña. Devuelve ['path' => ..., 'type' => 'image'|'video']. */
    /** Guarda una foto ($kind = 'image') o un video ($kind = 'video'); cada campo del formulario acepta solo su tipo. */
    public static function media(array $file, string $subdir, string $kind = 'image'): array
    {
        if ($kind === 'video') {
            return self::save($file, $subdir, self::VIDEOS, MAX_VIDEO_BYTES) + ['type' => 'video'];
        }
        return self::save($file, $subdir, self::IMAGES, MAX_IMAGE_BYTES) + ['type' => 'image'];
    }

    public static function delete(?string $relative): void
    {
        if (!$relative) {
            return;
        }
        $base = realpath(UPLOAD_PATH);
        $full = realpath(PUBLIC_PATH . '/' . ltrim($relative, '/'));
        if ($base && $full && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }

    private static function mime(array $file): string
    {
        if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            return '';
        }
        return (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    }

    private static function save(array $file, string $subdir, array $allowed, int $maxBytes): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ValidationException(['file' => 'Uno de los archivos pesa demasiado.']);
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidationException(['file' => 'No se pudo subir uno de los archivos. Inténtalo de nuevo.']);
        }
        if (($file['size'] ?? 0) > $maxBytes) {
            $mb = (int) round($maxBytes / 1048576);
            throw new ValidationException(['file' => "Cada archivo de este tipo puede pesar hasta {$mb} MB."]);
        }

        $mime = self::mime($file);
        if (!isset($allowed[$mime])) {
            $kinds = $allowed === self::IMAGES ? 'JPG, PNG o WEBP' : 'MP4, WEBM o MOV';
            throw new ValidationException(['file' => "Formato no permitido. Usa {$kinds}."]);
        }
        if (isset(self::IMAGES[$mime]) && @getimagesize($file['tmp_name']) === false) {
            throw new ValidationException(['file' => 'Una de las imágenes está dañada o no es válida.']);
        }

        $dir = UPLOAD_PATH . '/' . $subdir;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('No se pudo crear la carpeta de subidas.');
        }
        $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new \RuntimeException('No se pudo guardar el archivo.');
        }
        return ['path' => 'uploads/' . $subdir . '/' . $name];
    }
}
