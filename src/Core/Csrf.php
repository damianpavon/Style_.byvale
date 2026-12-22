<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function valid(?string $token): bool
    {
        Session::start();
        return $token !== null && $token !== '' && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    /** Verifica el token del formulario o del encabezado X-CSRF-Token. Corta la petición si no coincide. */
    public static function check(bool $json = false): void
    {
        $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (self::valid(is_string($sent) ? $sent : null)) {
            return;
        }
        $message = 'La sesión expiró. Recarga la página e inténtalo de nuevo.';
        if ($json) {
            json_out(['ok' => false, 'error' => $message], 419);
        }
        http_response_code(419);
        echo e($message);
        exit;
    }
}
