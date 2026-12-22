<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ProfessionalRepository;
use App\Repositories\SettingsRepository as Settings;

/** Datos que necesita el formulario de reserva en el navegador (se incrustan como JSON). */
final class BookingCatalog
{
    public static function payload(array $tree, array $professionals): array
    {
        $categories = [];
        foreach ($tree as $c) {
            $services = [];
            foreach ($c['loose'] as $s) {
                $services[] = self::service($s, null);
            }
            foreach ($c['groups'] as $g) {
                foreach ($g['services'] as $s) {
                    $services[] = self::service($s, $g['name']);
                }
            }
            $categories[] = ['id' => (int) $c['id'], 'name' => $c['name'], 'services' => $services];
        }

        $pros = [];
        foreach ($professionals as $p) {
            $pros[(int) $p['id']] = [
                'id' => (int) $p['id'],
                'name' => $p['name'],
                'headline' => $p['headline'],
                'photo' => media_url($p['photo']),
                'avg' => (float) $p['avg'],
                'count' => (int) $p['count'],
                'services' => ProfessionalRepository::serviceIds((int) $p['id']),
            ];
        }

        return [
            'categories' => $categories,
            'professionals' => $pros,
            'today' => today_str(),
            'lastDate' => Availability::lastBookableDate(),
            'whatsapp' => Settings::get('whatsapp'),
        ];
    }

    private static function service(array $s, ?string $group): array
    {
        return [
            'id' => (int) $s['id'],
            'name' => $s['name'],
            'group' => $group,
            'duration' => (int) $s['duration_min'],
            'price' => $s['price'] === null ? null : (int) $s['price'],
        ];
    }
}
