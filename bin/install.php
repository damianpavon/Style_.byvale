<?php
declare(strict_types=1);

/**
 * Crea las tablas y (opcionalmente) carga los datos iniciales.
 *
 *   php bin/install.php           crea las tablas que falten
 *   php bin/install.php --seed    además carga el catálogo inicial si la base está vacía
 */

if (PHP_SAPI !== 'cli') {
    exit('Solo desde la terminal.');
}

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Database;
use App\Core\SqlDialect;

$withSeed = in_array('--seed', $argv, true);
$sqlite = Database::driver() === 'sqlite';

$schema = file_get_contents(ROOT_PATH . '/database/schema.sql');
if ($sqlite) {
    $schema = SqlDialect::toSqlite($schema);
}

$pdo = Database::pdo();
foreach (SqlDialect::statements($schema) as $statement) {
    $pdo->exec($statement);
}
echo "Tablas listas.\n";

if ($withSeed) {
    if ((int) Database::value('SELECT COUNT(*) FROM categories') > 0) {
        echo "La base ya tiene catálogo; no se cargaron datos iniciales.\n";
    } else {
        $seed = file_get_contents(ROOT_PATH . '/database/seed.sql');
        Database::transaction(static function () use ($seed) {
            foreach (SqlDialect::statements($seed) as $statement) {
                Database::pdo()->exec($statement);
            }
        });
        echo "Datos iniciales cargados.\n";
    }
}
