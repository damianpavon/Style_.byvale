<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Citas. Estados: pending, confirmed, cancelled, completed, no_show. */
final class AppointmentRepository
{
    public const STATUSES = [
        'pending' => 'Pendiente',
        'confirmed' => 'Confirmada',
        'completed' => 'Realizada',
        'cancelled' => 'Cancelada',
        'no_show' => 'No asistió',
    ];

    /** Estados que ocupan la agenda. */
    public const BLOCKING = "('pending','confirmed')";

    public static function create(array $row): int
    {
        $row['created_at'] = now_str();
        return Database::insertRow('appointments', $row);
    }

    public static function codeExists(string $code): bool
    {
        return (int) Database::value('SELECT COUNT(*) FROM appointments WHERE code = ?', [$code]) > 0;
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT a.*, p.name AS professional_name, s.name AS service_name, s.duration_min
             FROM appointments a
             JOIN professionals p ON p.id = a.professional_id
             JOIN services s ON s.id = a.service_id
             WHERE a.id = ?',
            [$id]
        );
    }

    /**
     * Rangos ocupados (en minutos desde medianoche) agrupados por fecha.
     * @return array<string,array<int,array{0:int,1:int}>>
     */
    public static function busyByDate(int $professionalId, string $from, string $to, ?int $ignoreId = null): array
    {
        $rows = Database::all(
            'SELECT starts_at, ends_at FROM appointments
             WHERE professional_id = ? AND status IN ' . self::BLOCKING . '
               AND starts_at >= ? AND starts_at <= ? AND id <> ?',
            [$professionalId, $from . ' 00:00:00', $to . ' 23:59:59', $ignoreId ?? 0]
        );
        $out = [];
        foreach ($rows as $r) {
            $date = substr($r['starts_at'], 0, 10);
            $out[$date][] = [
                time_to_min(substr($r['starts_at'], 11, 5)),
                time_to_min(substr($r['ends_at'], 11, 5)) ?: 1440,
            ];
        }
        return $out;
    }

    public static function pendingFutureByContact(string $phone, ?string $email): int
    {
        $sql = "SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND starts_at >= ? AND (client_phone = ?";
        $params = [now_str(), $phone];
        if ($email) {
            $sql .= ' OR client_email = ?';
            $params[] = $email;
        }
        return (int) Database::value($sql . ')', $params);
    }

    /** Filtros: professional_id, date_from, date_to, status. */
    public static function search(array $f, int $limit = 300): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (!empty($f['professional_id'])) {
            $where[] = 'a.professional_id = ?';
            $params[] = (int) $f['professional_id'];
        }
        if (!empty($f['date_from'])) {
            $where[] = 'a.starts_at >= ?';
            $params[] = $f['date_from'] . ' 00:00:00';
        }
        if (!empty($f['date_to'])) {
            $where[] = 'a.starts_at <= ?';
            $params[] = $f['date_to'] . ' 23:59:59';
        }
        if (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $where[] = 'a.status = ?';
            $params[] = $f['status'];
        }
        return Database::all(
            'SELECT a.*, p.name AS professional_name, s.name AS service_name, s.duration_min
             FROM appointments a
             JOIN professionals p ON p.id = a.professional_id
             JOIN services s ON s.id = a.service_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.starts_at ASC LIMIT ' . (int) $limit,
            $params
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        if (isset(self::STATUSES[$status])) {
            Database::run('UPDATE appointments SET status = ?, updated_at = ? WHERE id = ?', [$status, now_str(), $id]);
        }
    }

    public static function reschedule(int $id, string $startsAt, string $endsAt): void
    {
        Database::run(
            "UPDATE appointments SET starts_at = ?, ends_at = ?, updated_at = ?,
               status = CASE WHEN status = 'cancelled' THEN 'pending' ELSE status END
             WHERE id = ?",
            [$startsAt, $endsAt, now_str(), $id]
        );
    }

    public static function stats(?int $professionalId = null): array
    {
        $scope = $professionalId ? ' AND professional_id = ' . (int) $professionalId : '';
        $today = today_str();
        return [
            'today' => (int) Database::value(
                "SELECT COUNT(*) FROM appointments WHERE status IN " . self::BLOCKING . " AND starts_at >= ? AND starts_at <= ?" . $scope,
                [$today . ' 00:00:00', $today . ' 23:59:59']
            ),
            'pending' => (int) Database::value(
                "SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND starts_at >= ?" . $scope,
                [now_str()]
            ),
            'upcoming' => (int) Database::value(
                "SELECT COUNT(*) FROM appointments WHERE status IN " . self::BLOCKING . " AND starts_at >= ?" . $scope,
                [now_str()]
            ),
        ];
    }

    /** Próximas citas pendientes o confirmadas, de la más cercana a la más lejana. */
    public static function upcoming(int $limit = 8, ?int $professionalId = null): array
    {
        $now = now_str();
        $upcoming = array_filter(
            self::search(['professional_id' => $professionalId, 'date_from' => today_str()], 300),
            static fn ($a) => in_array($a['status'], ['pending', 'confirmed'], true) && $a['starts_at'] >= $now
        );
        return array_slice(array_values($upcoming), 0, $limit);
    }
}
