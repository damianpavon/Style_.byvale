<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Upload;

/** Reseñas con fotos y videos. Estados: pending, approved, rejected. */
final class ReviewRepository
{
    public const STATUSES = ['pending' => 'Pendientes', 'approved' => 'Aprobadas', 'rejected' => 'Rechazadas'];

    /** Reseñas aprobadas, de la más reciente a la más antigua. */
    public static function approved(int $limit = 30): array
    {
        return self::attachMedia(Database::all(
            "SELECT r.*, p.name AS professional_name, s.name AS service_name
             FROM reviews r
             JOIN professionals p ON p.id = r.professional_id
             LEFT JOIN services s ON s.id = r.service_id
             WHERE r.status = 'approved'
             ORDER BY r.created_at DESC, r.id DESC LIMIT " . (int) $limit
        ));
    }

    /** Promedio general y cantidad de reseñas aprobadas. */
    public static function summary(): array
    {
        $row = Database::one("SELECT AVG(rating) AS avg_rating, COUNT(*) AS n FROM reviews WHERE status = 'approved'");
        return ['avg' => round((float) ($row['avg_rating'] ?? 0), 1), 'count' => (int) ($row['n'] ?? 0)];
    }

    public static function counts(): array
    {
        $out = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach (Database::all('SELECT status, COUNT(*) AS n FROM reviews GROUP BY status') as $r) {
            $out[$r['status']] = (int) $r['n'];
        }
        return $out;
    }

    public static function adminList(string $status, ?int $professionalId = null, int $limit = 100): array
    {
        $where = ['r.status = ?'];
        $params = [$status];
        if ($professionalId) {
            $where[] = 'r.professional_id = ?';
            $params[] = $professionalId;
        }
        return self::attachMedia(Database::all(
            'SELECT r.*, p.name AS professional_name, s.name AS service_name
             FROM reviews r
             JOIN professionals p ON p.id = r.professional_id
             LEFT JOIN services s ON s.id = r.service_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.created_at DESC, r.id DESC LIMIT ' . (int) $limit,
            $params
        ));
    }

    public static function countRecentByIp(string $ipHash, string $since): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM reviews WHERE ip_hash = ? AND created_at >= ?', [$ipHash, $since]);
    }

    /** @param array<int,array{path:string,type:string}> $media */
    public static function create(array $row, array $media): int
    {
        return Database::transaction(static function () use ($row, $media) {
            $row['created_at'] = now_str();
            $id = Database::insertRow('reviews', $row);
            foreach ($media as $m) {
                Database::insertRow('review_media', [
                    'review_id' => $id, 'type' => $m['type'], 'path' => $m['path'], 'created_at' => now_str(),
                ]);
            }
            return $id;
        });
    }

    public static function setStatus(int $id, string $status): void
    {
        if (isset(self::STATUSES[$status])) {
            Database::run('UPDATE reviews SET status = ? WHERE id = ?', [$status, $id]);
        }
    }

    public static function delete(int $id): void
    {
        $paths = array_column(Database::all('SELECT path FROM review_media WHERE review_id = ?', [$id]), 'path');
        Database::run('DELETE FROM reviews WHERE id = ?', [$id]);
        foreach ($paths as $p) {
            Upload::delete($p);
        }
    }

    public static function deleteMedia(int $mediaId): void
    {
        $path = Database::value('SELECT path FROM review_media WHERE id = ?', [$mediaId]);
        Database::run('DELETE FROM review_media WHERE id = ?', [$mediaId]);
        Upload::delete($path ?: null);
    }

    private static function attachMedia(array $reviews): array
    {
        if (!$reviews) {
            return [];
        }
        $ids = array_map(static fn ($r) => (int) $r['id'], $reviews);
        $rows = Database::all(
            'SELECT * FROM review_media WHERE review_id IN (' . implode(',', $ids) . ') ORDER BY id'
        );
        $byReview = [];
        foreach ($rows as $m) {
            $byReview[(int) $m['review_id']][] = $m;
        }
        foreach ($reviews as &$r) {
            $r['media'] = $byReview[(int) $r['id']] ?? [];
        }
        unset($r);
        return $reviews;
    }
}
