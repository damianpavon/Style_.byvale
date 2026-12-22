<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Upload;

/** Categorías, subcategorías y servicios. */
final class CatalogRepository
{
    /**
     * Árbol público: cada categoría trae 'loose' (servicios sin subcategoría)
     * y 'groups' (subcategorías con sus servicios). Solo lo activo y no vacío.
     */
    public static function publicTree(): array
    {
        $cats = Database::all('SELECT * FROM categories WHERE active = 1 ORDER BY sort_order, id');
        $subs = Database::all('SELECT * FROM subcategories WHERE active = 1 ORDER BY sort_order, id');
        $svcs = Database::all('SELECT * FROM services WHERE active = 1 ORDER BY sort_order, id');

        $tree = [];
        foreach ($cats as $c) {
            $c['loose'] = [];
            $c['groups'] = [];
            $tree[(int) $c['id']] = $c;
        }
        $groups = [];
        foreach ($subs as $s) {
            if (isset($tree[(int) $s['category_id']])) {
                $s['services'] = [];
                $groups[(int) $s['id']] = $s;
            }
        }
        foreach ($svcs as $sv) {
            $cid = (int) $sv['category_id'];
            $sid = (int) ($sv['subcategory_id'] ?? 0);
            if (!isset($tree[$cid])) {
                continue;
            }
            if ($sid && isset($groups[$sid]) && (int) $groups[$sid]['category_id'] === $cid) {
                $groups[$sid]['services'][] = $sv;
            } else {
                $tree[$cid]['loose'][] = $sv;
            }
        }
        foreach ($groups as $g) {
            if ($g['services']) {
                $tree[(int) $g['category_id']]['groups'][] = $g;
            }
        }
        return array_values(array_filter($tree, static fn ($c) => $c['loose'] || $c['groups']));
    }

    // ---- Categorías ----------------------------------------------------

    public static function categories(): array
    {
        return Database::all('SELECT * FROM categories ORDER BY sort_order, id');
    }

    public static function category(int $id): ?array
    {
        return Database::one('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function saveCategory(array $d, ?int $id = null): int
    {
        $row = [
            'name' => $d['name'],
            'nav_label' => $d['nav_label'] !== '' ? $d['nav_label'] : null,
            'slug' => self::uniqueSlug('categories', $d['name'], $id),
            'description' => $d['description'] !== '' ? $d['description'] : null,
            'sort_order' => (int) $d['sort_order'],
            'active' => (int) $d['active'],
        ];
        return self::persist('categories', $row, $id, $d['image'] ?? null);
    }

    public static function deleteCategory(int $id): void
    {
        $images = array_column(Database::all('SELECT image FROM services WHERE category_id = ?', [$id]), 'image');
        $images[] = Database::value('SELECT image FROM categories WHERE id = ?', [$id]);
        Database::run('DELETE FROM categories WHERE id = ?', [$id]);
        foreach ($images as $img) {
            Upload::delete($img ?: null);
        }
    }

    // ---- Subcategorías -------------------------------------------------

    public static function subcategories(): array
    {
        return Database::all(
            'SELECT s.*, c.name AS category_name FROM subcategories s
             JOIN categories c ON c.id = s.category_id
             ORDER BY c.sort_order, c.id, s.sort_order, s.id'
        );
    }

    public static function subcategory(int $id): ?array
    {
        return Database::one('SELECT * FROM subcategories WHERE id = ?', [$id]);
    }

    public static function saveSubcategory(array $d, ?int $id = null): int
    {
        $row = [
            'category_id' => (int) $d['category_id'],
            'name' => $d['name'],
            'description' => $d['description'] !== '' ? $d['description'] : null,
            'sort_order' => (int) $d['sort_order'],
            'active' => (int) $d['active'],
        ];
        return self::persist('subcategories', $row, $id);
    }

    public static function deleteSubcategory(int $id): void
    {
        Database::run('DELETE FROM subcategories WHERE id = ?', [$id]);
    }

    // ---- Servicios -----------------------------------------------------

    public static function services(): array
    {
        return Database::all(
            'SELECT sv.*, c.name AS category_name, sc.name AS subcategory_name
             FROM services sv
             JOIN categories c ON c.id = sv.category_id
             LEFT JOIN subcategories sc ON sc.id = sv.subcategory_id
             ORDER BY c.sort_order, c.id, sv.sort_order, sv.id'
        );
    }

    public static function service(int $id): ?array
    {
        return Database::one('SELECT * FROM services WHERE id = ?', [$id]);
    }

    public static function saveService(array $d, ?int $id = null): int
    {
        $subId = (int) ($d['subcategory_id'] ?? 0);
        if ($subId) {
            // La subcategoría debe pertenecer a la categoría elegida.
            $ok = (int) Database::value(
                'SELECT COUNT(*) FROM subcategories WHERE id = ? AND category_id = ?',
                [$subId, (int) $d['category_id']]
            );
            if (!$ok) {
                $subId = 0;
            }
        }
        $row = [
            'category_id' => (int) $d['category_id'],
            'subcategory_id' => $subId ?: null,
            'name' => $d['name'],
            'description' => $d['description'] !== '' ? $d['description'] : null,
            'price' => $d['price'] !== '' && $d['price'] !== null ? max(0, (int) $d['price']) : null,
            'duration_min' => max(5, min(600, (int) $d['duration_min'])),
            'sort_order' => (int) $d['sort_order'],
            'active' => (int) $d['active'],
        ];
        if (!$id) {
            $row['created_at'] = now_str();
        }
        return self::persist('services', $row, $id, $d['image'] ?? null);
    }

    public static function deleteService(int $id): void
    {
        $image = Database::value('SELECT image FROM services WHERE id = ?', [$id]);
        Database::run('DELETE FROM services WHERE id = ?', [$id]);
        Upload::delete($image ?: null);
    }

    // ---- Internos ------------------------------------------------------

    private static function persist(string $table, array $row, ?int $id, ?string $newImage = null): int
    {
        if ($newImage !== null) {
            if ($id) {
                Upload::delete(Database::value("SELECT image FROM {$table} WHERE id = ?", [$id]) ?: null);
            }
            $row['image'] = $newImage;
        }
        if ($id) {
            Database::updateRow($table, $row, $id);
            return $id;
        }
        return Database::insertRow($table, $row);
    }

    private static function uniqueSlug(string $table, string $name, ?int $ignoreId): string
    {
        $base = slugify($name) ?: 'seccion';
        $slug = $base;
        $n = 2;
        while ((int) Database::value("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id <> ?", [$slug, $ignoreId ?? 0]) > 0) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}
