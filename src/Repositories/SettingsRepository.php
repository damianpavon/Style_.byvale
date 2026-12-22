<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Ajustes del sitio (clave/valor). Se leen una sola vez por petición. */
final class SettingsRepository
{
    /** Claves que se pueden editar desde el panel. */
    public const EDITABLE = [
        'site_name', 'tagline', 'hero_text', 'whatsapp', 'whatsapp_display', 'instagram_url', 'tiktok_url',
        'map_lat', 'map_lng', 'address', 'opening_hours', 'booking_note',
        'slot_interval', 'min_notice_hours', 'max_days_ahead',
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::all('SELECT setting_key, setting_value FROM settings') as $r) {
                self::$cache[$r['setting_key']] = (string) $r['setting_value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::all()[$key] ?? $default;
    }

    public static function int(string $key, int $default): int
    {
        $v = self::get($key, '');
        return $v === '' ? $default : (int) $v;
    }

    public static function saveMany(array $values): void
    {
        Database::transaction(static function () use ($values) {
            foreach ($values as $key => $value) {
                if (!in_array($key, self::EDITABLE, true)) {
                    continue;
                }
                $exists = (int) Database::value('SELECT COUNT(*) FROM settings WHERE setting_key = ?', [$key]);
                if ($exists) {
                    Database::run('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [$value, $key]);
                } else {
                    Database::insertRow('settings', ['setting_key' => $key, 'setting_value' => $value]);
                }
            }
        });
        self::$cache = null;
    }
}
