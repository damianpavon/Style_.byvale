<?php
declare(strict_types=1);

/** Arranque común de los endpoints JSON del sitio público. */

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\ValidationException;

set_exception_handler(static function (\Throwable $e): void {
    if ($e instanceof ValidationException) {
        json_out(['ok' => false, 'error' => $e->getMessage(), 'errors' => $e->errors], 422);
    }
    error_log('[stylebyvale] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $debug = \App\Core\Env::get('APP_ENV', 'production') !== 'production';
    json_out(['ok' => false, 'error' => $debug ? $e->getMessage() : 'Ocurrió un error inesperado. Inténtalo de nuevo en un momento.'], 500);
});

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        json_out(['ok' => false, 'error' => 'Método no permitido.'], 405);
    }
}
