<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Acceso a la base de datos con PDO. MariaDB/MySQL en producción.
 * SQLite solo existe para desarrollo y pruebas locales sin instalar MariaDB.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function driver(): string
    {
        return Env::get('DB_DRIVER', 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    }

    public static function pdo(): PDO
    {
        if (self::$pdo) {
            return self::$pdo;
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if (self::driver() === 'sqlite') {
            $path = Env::get('DB_SQLITE_PATH', ROOT_PATH . '/storage/dev.sqlite');
            if ($path[0] !== '/') {
                $path = ROOT_PATH . '/' . $path;
            }
            self::$pdo = new PDO('sqlite:' . $path, null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                Env::get('DB_HOST', '127.0.0.1'),
                Env::get('DB_PORT', '3306'),
                Env::get('DB_NAME', 'stylebyvale')
            );
            $options[PDO::ATTR_EMULATE_PREPARES] = false;
            self::$pdo = new PDO($dsn, Env::get('DB_USER', 'root'), Env::get('DB_PASS', ''), $options);
        }
        return self::$pdo;
    }

    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function run(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    /** Los nombres de tabla y columna vienen siempre del código, nunca del usuario. */
    public static function insertRow(string $table, array $row): int
    {
        $cols = array_keys($row);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES ('
            . implode(', ', array_fill(0, count($cols), '?')) . ')';
        return self::insert($sql, array_values($row));
    }

    public static function updateRow(string $table, array $row, int $id): void
    {
        $sets = implode(', ', array_map(static fn ($c) => $c . ' = ?', array_keys($row)));
        self::run('UPDATE ' . $table . ' SET ' . $sets . ' WHERE id = ?', [...array_values($row), $id]);
    }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Bloqueo de fila para serializar reservas concurrentes (solo MySQL/MariaDB). */
    public static function forUpdate(): string
    {
        return self::driver() === 'mysql' ? ' FOR UPDATE' : '';
    }
}
