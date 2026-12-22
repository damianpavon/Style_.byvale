<?php
declare(strict_types=1);

namespace App\Core;

/** Sesión del panel: login con límite de intentos, roles admin y professional. */
final class Auth
{
    private const MAX_ATTEMPTS = 8;
    private const WINDOW_MINUTES = 15;

    public static function user(): ?array
    {
        Session::start();
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /** Profesional vinculada al usuario actual (null si es admin sin perfil). */
    public static function professionalId(): ?int
    {
        $id = self::user()['professional_id'] ?? null;
        return $id ? (int) $id : null;
    }

    /** Devuelve null si entró bien, o el mensaje de error. */
    public static function attempt(string $email, string $password): ?string
    {
        $ip = client_ip();
        $since = now_dt()->modify('-' . self::WINDOW_MINUTES . ' minutes')->format('Y-m-d H:i:s');
        $recent = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?',
            [$ip, $since]
        );
        if ($recent >= self::MAX_ATTEMPTS) {
            return 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.';
        }

        $user = Database::one('SELECT * FROM users WHERE email = ? AND active = 1', [mb_strtolower(trim($email))]);
        if ($user) {
            $ok = password_verify($password, $user['password_hash']);
        } else {
            password_hash($password, PASSWORD_DEFAULT); // iguala el tiempo de respuesta
            $ok = false;
        }

        if (!$ok) {
            Database::insertRow('login_attempts', ['ip' => $ip, 'attempted_at' => now_str()]);
            Database::run('DELETE FROM login_attempts WHERE attempted_at < ?', [now_dt()->modify('-1 day')->format('Y-m-d H:i:s')]);
            return 'Correo o contraseña incorrectos.';
        }

        Database::run('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
        Database::run('UPDATE users SET last_login_at = ? WHERE id = ?', [now_str(), $user['id']]);

        Session::start();
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'professional_id' => $user['professional_id'] ? (int) $user['professional_id'] : null,
        ];
        return null;
    }

    public static function logout(): void
    {
        Session::start();
        unset($_SESSION['user']);
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('/admin/login.php');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            echo 'No tienes permiso para ver esta página.';
            exit;
        }
    }
}
