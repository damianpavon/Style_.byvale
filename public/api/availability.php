<?php
declare(strict_types=1);

/**
 * Disponibilidad real de una profesional para un servicio.
 *   GET ?professional_id=1&service_id=5&month=2026-12   -> días con horas libres
 *   GET ?professional_id=1&service_id=5&date=2026-12-21 -> horas libres de ese día
 */

require __DIR__ . '/_api.php';

use App\Services\Availability;

require_method('GET');

$professionalId = (int) ($_GET['professional_id'] ?? 0);
$serviceId = (int) ($_GET['service_id'] ?? 0);
if (!$professionalId || !$serviceId) {
    json_out(['ok' => false, 'error' => 'Faltan el servicio o la profesional.'], 422);
}

if (isset($_GET['date'])) {
    $date = (string) $_GET['date'];
    if (!valid_date($date)) {
        json_out(['ok' => false, 'error' => 'Fecha inválida.'], 422);
    }
    json_out(['ok' => true, 'date' => $date, 'slots' => Availability::slotsForDate($professionalId, $serviceId, $date)]);
}

$month = (string) ($_GET['month'] ?? substr(today_str(), 0, 7));
json_out(['ok' => true, 'month' => $month, 'days' => (object) Availability::daysWithSlots($professionalId, $serviceId, $month)]);
