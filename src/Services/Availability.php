<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Repositories\ProfessionalRepository;
use App\Repositories\SettingsRepository as Settings;
use App\Core\Database;
use DateTimeImmutable;

/**
 * Calcula las horas reales de una profesional para un servicio:
 * horario del día, colación, días libres, citas ya tomadas, duración del servicio,
 * aviso mínimo y días máximos hacia adelante.
 */
final class Availability
{
    /** @return string[] horas de inicio libres, formato HH:MM */
    public static function slotsForDate(int $professionalId, int $serviceId, string $date, ?int $ignoreAppointmentId = null): array
    {
        if (!valid_date($date) || !self::insideBookingWindow($date)) {
            return [];
        }
        $data = self::load($professionalId, $serviceId, $date, $date, $ignoreAppointmentId);
        return $data ? self::daySlots($data, $date, true) : [];
    }

    /**
     * Días de un mes (YYYY-MM) con al menos una hora libre.
     * @return array<string,int> fecha => cantidad de horas libres
     */
    public static function daysWithSlots(int $professionalId, int $serviceId, string $month): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return [];
        }
        $first = max($month . '-01', today_str());
        $lastOfMonth = (new DateTimeImmutable($month . '-01', app_tz()))->modify('last day of this month')->format('Y-m-d');
        $last = min($lastOfMonth, self::lastBookableDate());
        if ($first > $last) {
            return [];
        }
        $data = self::load($professionalId, $serviceId, $first, $last, null);
        if (!$data) {
            return [];
        }
        $out = [];
        for ($d = new DateTimeImmutable($first, app_tz()); $d->format('Y-m-d') <= $last; $d = $d->modify('+1 day')) {
            $date = $d->format('Y-m-d');
            $n = count(self::daySlots($data, $date, true));
            if ($n > 0) {
                $out[$date] = $n;
            }
        }
        return $out;
    }

    /**
     * ¿Cabe la cita a esa hora exacta? Lo usa el panel (reagendar y citas manuales),
     * donde no se exige la grilla de intervalos ni el aviso mínimo.
     */
    public static function isFree(int $professionalId, int $serviceId, string $date, string $time, ?int $ignoreAppointmentId = null): bool
    {
        if (!valid_date($date) || !valid_time($time) || $date < today_str()) {
            return false;
        }
        $data = self::load($professionalId, $serviceId, $date, $date, $ignoreAppointmentId);
        if (!$data) {
            return false;
        }
        $day = self::dayContext($data, $date);
        return $day !== null && self::fits($day, $data['duration'], (int) time_to_min($time));
    }

    public static function lastBookableDate(): string
    {
        $days = max(1, Settings::int('max_days_ahead', 45));
        return now_dt()->modify("+{$days} days")->format('Y-m-d');
    }

    // ---- Internos ------------------------------------------------------

    private static function insideBookingWindow(string $date): bool
    {
        return $date >= today_str() && $date <= self::lastBookableDate();
    }

    private static function earliestStart(): DateTimeImmutable
    {
        $hours = max(0, Settings::int('min_notice_hours', 3));
        return now_dt()->modify("+{$hours} hours");
    }

    private static function load(int $professionalId, int $serviceId, string $from, string $to, ?int $ignoreId): ?array
    {
        $service = Database::one('SELECT id, duration_min FROM services WHERE id = ? AND active = 1', [$serviceId]);
        if (!$service || !ProfessionalRepository::performs($professionalId, $serviceId)) {
            return null;
        }
        return [
            'duration' => (int) $service['duration_min'],
            'schedules' => ProfessionalRepository::schedule($professionalId),
            'offs' => Database::all(
                'SELECT date_from, date_to FROM professional_time_off
                 WHERE professional_id = ? AND date_to >= ? AND date_from <= ?',
                [$professionalId, $from, $to]
            ),
            'busy' => AppointmentRepository::busyByDate($professionalId, $from, $to, $ignoreId),
        ];
    }

    /** Horario efectivo del día: inicio, fin y bloques ocupados (colación + citas). */
    private static function dayContext(array $data, string $date): ?array
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date, app_tz());
        $sched = $data['schedules'][(int) $dt->format('N')] ?? null;
        if (!$sched) {
            return null;
        }
        foreach ($data['offs'] as $off) {
            if ($off['date_from'] <= $date && $off['date_to'] >= $date) {
                return null;
            }
        }
        $blocked = $data['busy'][$date] ?? [];
        if ($sched['break_start'] && $sched['break_end']) {
            $blocked[] = [(int) time_to_min($sched['break_start']), (int) time_to_min($sched['break_end'])];
        }
        return [
            'start' => (int) time_to_min($sched['start_time']),
            'end' => (int) time_to_min($sched['end_time']),
            'blocked' => $blocked,
        ];
    }

    private static function fits(array $day, int $duration, int $start): bool
    {
        if ($start < $day['start'] || $start + $duration > $day['end']) {
            return false;
        }
        foreach ($day['blocked'] as [$from, $to]) {
            if ($start < $to && $start + $duration > $from) {
                return false;
            }
        }
        return true;
    }

    private static function daySlots(array $data, string $date, bool $applyNotice): array
    {
        $day = self::dayContext($data, $date);
        if (!$day) {
            return [];
        }
        $step = max(5, Settings::int('slot_interval', 30));
        $earliest = $applyNotice ? self::earliestStart() : null;
        $slots = [];
        for ($t = $day['start']; $t + $data['duration'] <= $day['end']; $t += $step) {
            if (!self::fits($day, $data['duration'], $t)) {
                continue;
            }
            if ($earliest) {
                $slotStart = new DateTimeImmutable($date . ' ' . min_to_time($t) . ':00', app_tz());
                if ($slotStart < $earliest) {
                    continue;
                }
            }
            $slots[] = min_to_time($t);
        }
        return $slots;
    }
}
