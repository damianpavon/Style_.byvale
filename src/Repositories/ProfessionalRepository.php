<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Upload;

/** Profesionales, servicios que realizan, horarios semanales y días libres. */
final class ProfessionalRepository
{
    /** Promedio y cantidad de reseñas aprobadas por profesional. */
    public static function ratings(): array
    {
        $rows = Database::all(
            "SELECT professional_id, AVG(rating) AS avg_rating, COUNT(*) AS n
             FROM reviews WHERE status = 'approved' GROUP BY professional_id"
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['professional_id']] = ['avg' => round((float) $r['avg_rating'], 1), 'count' => (int) $r['n']];
        }
        return $out;
    }

    private static function withRatings(array $list): array
    {
        $ratings = self::ratings();
        foreach ($list as &$p) {
            $r = $ratings[(int) $p['id']] ?? ['avg' => 0.0, 'count' => 0];
            $p['avg'] = $r['avg'];
            $p['count'] = $r['count'];
        }
        unset($p);
        return $list;
    }

    public static function listActive(): array
    {
        return self::withRatings(Database::all('SELECT * FROM professionals WHERE active = 1 ORDER BY sort_order, id'));
    }

    public static function all(): array
    {
        return self::withRatings(Database::all('SELECT * FROM professionals ORDER BY sort_order, id'));
    }

    public static function find(int $id): ?array
    {
        $p = Database::one('SELECT * FROM professionals WHERE id = ?', [$id]);
        return $p ? self::withRatings([$p])[0] : null;
    }

    public static function performs(int $professionalId, int $serviceId): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM professional_services ps
             JOIN professionals p ON p.id = ps.professional_id
             WHERE ps.professional_id = ? AND ps.service_id = ? AND p.active = 1',
            [$professionalId, $serviceId]
        ) > 0;
    }

    public static function save(array $d, ?int $id = null): int
    {
        $row = [
            'name' => $d['name'],
            'headline' => $d['headline'] !== '' ? $d['headline'] : null,
            'bio' => $d['bio'] !== '' ? $d['bio'] : null,
            'experience_years' => $d['experience_years'] !== '' ? max(0, (int) $d['experience_years']) : null,
            'certifications' => $d['certifications'] !== '' ? $d['certifications'] : null,
        ];
        if (array_key_exists('sort_order', $d)) {
            $row['sort_order'] = (int) $d['sort_order'];
        }
        if (array_key_exists('active', $d)) {
            $row['active'] = (int) $d['active'];
        }
        if (($d['photo'] ?? null) !== null) {
            if ($id) {
                Upload::delete(Database::value('SELECT photo FROM professionals WHERE id = ?', [$id]) ?: null);
            }
            $row['photo'] = $d['photo'];
        }
        if ($id) {
            Database::updateRow('professionals', $row, $id);
            return $id;
        }
        $row['created_at'] = now_str();
        return Database::insertRow('professionals', $row);
    }

    public static function delete(int $id): void
    {
        $photo = Database::value('SELECT photo FROM professionals WHERE id = ?', [$id]);
        Database::run('DELETE FROM professionals WHERE id = ?', [$id]); // falla si tiene citas (RESTRICT)
        Upload::delete($photo ?: null);
    }

    // ---- Servicios que realiza ----------------------------------------

    public static function serviceIds(int $id): array
    {
        return array_map('intval', array_column(
            Database::all('SELECT service_id FROM professional_services WHERE professional_id = ?', [$id]),
            'service_id'
        ));
    }

    public static function setServices(int $id, array $serviceIds): void
    {
        Database::transaction(static function () use ($id, $serviceIds) {
            Database::run('DELETE FROM professional_services WHERE professional_id = ?', [$id]);
            foreach (array_unique(array_map('intval', $serviceIds)) as $sid) {
                if ($sid > 0 && CatalogRepository::service($sid)) {
                    Database::insertRow('professional_services', ['professional_id' => $id, 'service_id' => $sid]);
                }
            }
        });
    }

    // ---- Horario semanal ----------------------------------------------

    /** @return array<int,array> indexado por día (1 = lunes ... 7 = domingo) */
    public static function schedule(int $id): array
    {
        $out = [];
        foreach (Database::all('SELECT * FROM professional_schedules WHERE professional_id = ?', [$id]) as $r) {
            $out[(int) $r['weekday']] = $r;
        }
        return $out;
    }

    /** @param array<int,array> $days entrada del formulario indexada por día */
    public static function saveSchedule(int $id, array $days): void
    {
        Database::transaction(static function () use ($id, $days) {
            Database::run('DELETE FROM professional_schedules WHERE professional_id = ?', [$id]);
            for ($wd = 1; $wd <= 7; $wd++) {
                $d = $days[$wd] ?? [];
                if (empty($d['active'])) {
                    continue;
                }
                $start = time_hms($d['start'] ?? '');
                $end = time_hms($d['end'] ?? '');
                if (!$start || !$end || $start >= $end) {
                    continue;
                }
                $bs = time_hms($d['break_start'] ?? '');
                $be = time_hms($d['break_end'] ?? '');
                if (!$bs || !$be || $bs >= $be) {
                    $bs = $be = null;
                }
                Database::insertRow('professional_schedules', [
                    'professional_id' => $id, 'weekday' => $wd,
                    'start_time' => $start, 'end_time' => $end,
                    'break_start' => $bs, 'break_end' => $be,
                ]);
            }
        });
    }

    // ---- Días libres ---------------------------------------------------

    public static function timeOff(int $id): array
    {
        return Database::all(
            'SELECT * FROM professional_time_off WHERE professional_id = ? AND date_to >= ? ORDER BY date_from',
            [$id, today_str()]
        );
    }

    public static function addTimeOff(int $id, string $from, string $to, ?string $reason): void
    {
        Database::insertRow('professional_time_off', [
            'professional_id' => $id, 'date_from' => $from, 'date_to' => $to,
            'reason' => $reason !== null && $reason !== '' ? $reason : null,
        ]);
    }

    public static function deleteTimeOff(int $timeOffId, int $professionalId): void
    {
        Database::run('DELETE FROM professional_time_off WHERE id = ? AND professional_id = ?', [$timeOffId, $professionalId]);
    }
}
