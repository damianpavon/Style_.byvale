<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Upload;

/** Publicaciones destacadas de Instagram y TikTok (portada + enlace). */
final class CarouselRepository
{
    public const PLATFORMS = ['instagram' => 'Instagram', 'tiktok' => 'TikTok'];

    public static function active(): array
    {
        return Database::all('SELECT * FROM carousel_items WHERE active = 1 ORDER BY sort_order, id DESC');
    }

    public static function all(): array
    {
        return Database::all('SELECT * FROM carousel_items ORDER BY sort_order, id DESC');
    }

    public static function save(array $d, ?int $id = null): int
    {
        $row = [
            'platform' => isset(self::PLATFORMS[$d['platform']]) ? $d['platform'] : 'instagram',
            'title' => $d['title'] !== '' ? $d['title'] : null,
            'link_url' => $d['link_url'],
            'sort_order' => (int) $d['sort_order'],
            'active' => (int) $d['active'],
        ];
        if (($d['image'] ?? null) !== null) {
            if ($id) {
                Upload::delete(Database::value('SELECT image FROM carousel_items WHERE id = ?', [$id]) ?: null);
            }
            $row['image'] = $d['image'];
        }
        if ($id) {
            Database::updateRow('carousel_items', $row, $id);
            return $id;
        }
        return Database::insertRow('carousel_items', $row);
    }

    public static function delete(int $id): void
    {
        $image = Database::value('SELECT image FROM carousel_items WHERE id = ?', [$id]);
        Database::run('DELETE FROM carousel_items WHERE id = ?', [$id]);
        Upload::delete($image ?: null);
    }
}
