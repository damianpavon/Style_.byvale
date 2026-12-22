<?php
declare(strict_types=1);

namespace App\Core;

/** Utilidades para ejecutar los .sql del proyecto (y traducirlos a SQLite en desarrollo). */
final class SqlDialect
{
    /** Quita comentarios y separa las sentencias por ';' al final de línea. */
    public static function statements(string $sql): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $sql) ?: [] as $line) {
            if (preg_match('/^\s*--/', $line)) {
                continue;
            }
            $lines[] = $line;
        }
        $parts = preg_split('/;\s*(?:\R|$)/', implode("\n", $lines)) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn ($s) => $s !== ''));
    }

    /** Traduce el esquema MariaDB a SQLite (solo para desarrollo local). */
    public static function toSqlite(string $sql): string
    {
        $sql = preg_replace('/^\s*SET\s+.*;\s*$/mi', '', $sql) ?? $sql;
        $sql = preg_replace('/INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql) ?? $sql;
        $sql = preg_replace('/^\s*KEY\s+\w+\s*\([^)]*\),?\s*$/mi', '', $sql) ?? $sql;
        $sql = preg_replace('/UNIQUE KEY\s+\w+\s*\(/i', 'UNIQUE (', $sql) ?? $sql;
        $sql = preg_replace('/\)\s*ENGINE=[^;]*;/i', ');', $sql) ?? $sql;
        $sql = preg_replace('/,(\s*\))/', '$1', $sql) ?? $sql;
        return $sql;
    }
}
