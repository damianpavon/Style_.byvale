<?php
declare(strict_types=1);

/**
 * Arranque común: constantes, autoload, entorno, zona horaria y cabeceras de seguridad.
 * Lo incluyen todas las páginas públicas, la API y el panel.
 */

define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
define('VIEW_PATH', ROOT_PATH . '/views');

// Límites de archivos subidos por clientes y panel.
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;   // 5 MB por foto
const MAX_VIDEO_BYTES = 15 * 1024 * 1024;  // 15 MB por video
const MAX_REVIEW_PHOTOS = 4;
const MAX_REVIEW_VIDEOS = 1;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/helpers.php';

\App\Core\Env::load(ROOT_PATH . '/.env');

date_default_timezone_set(\App\Core\Env::get('APP_TIMEZONE', 'America/Santiago'));

$appDebug = \App\Core\Env::get('APP_ENV', 'production') !== 'production';
error_reporting(E_ALL);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
