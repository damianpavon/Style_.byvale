<?php
declare(strict_types=1);

/**
 * Crea (o actualiza la clave de) una cuenta de administrador.
 *
 *   php bin/create-admin.php "Vale" vale@correo.cl "UnaClaveLarga123"
 */

if (PHP_SAPI !== 'cli') {
    exit('Solo desde la terminal.');
}

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Database;
use App\Repositories\UserRepository;

[$script, $name, $email, $password] = array_pad($argv, 4, null);

if (!$name || !$email || !$password) {
    fwrite(STDERR, "Uso: php bin/create-admin.php \"Nombre\" correo@dominio.cl \"clave\"\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "El correo no es válido.\n");
    exit(1);
}
if (mb_strlen($password) < 10) {
    fwrite(STDERR, "La clave debe tener al menos 10 caracteres.\n");
    exit(1);
}

$existing = Database::one('SELECT id FROM users WHERE email = ?', [mb_strtolower($email)]);
if ($existing) {
    UserRepository::update((int) $existing['id'], ['password' => $password, 'name' => $name, 'role' => 'admin', 'active' => 1]);
    echo "Cuenta actualizada: {$email}\n";
} else {
    UserRepository::create($name, $email, $password, 'admin');
    echo "Administradora creada: {$email}\n";
}
