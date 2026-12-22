<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Cuentas del panel. */
final class UserRepository
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function forProfessional(int $professionalId): ?array
    {
        return Database::one('SELECT * FROM users WHERE professional_id = ? ORDER BY id LIMIT 1', [$professionalId]);
    }

    public static function emailTaken(string $email, ?int $ignoreId = null): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [mb_strtolower($email), $ignoreId ?? 0]
        ) > 0;
    }

    public static function create(string $name, string $email, string $password, string $role, ?int $professionalId = null): int
    {
        return Database::insertRow('users', [
            'name' => $name,
            'email' => mb_strtolower(trim($email)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role === 'admin' ? 'admin' : 'professional',
            'professional_id' => $professionalId,
            'active' => 1,
            'created_at' => now_str(),
        ]);
    }

    public static function update(int $id, array $fields): void
    {
        if (isset($fields['password'])) {
            $fields['password_hash'] = password_hash($fields['password'], PASSWORD_DEFAULT);
            unset($fields['password']);
        }
        if (isset($fields['email'])) {
            $fields['email'] = mb_strtolower(trim($fields['email']));
        }
        Database::updateRow('users', $fields, $id);
    }
}
